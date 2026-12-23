<?php
namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;

/** بوابة Paymob عبر Intention API (صفحة الدفع الموحّدة) */
class PaymobGateway
{
    /** ترتيب الحقول الذي تحسب به Paymob توقيع HMAC لإشعارات العمليات */
    private const HMAC_FIELDS = [
        'amount_cents', 'created_at', 'currency', 'error_occured', 'has_parent_transaction', 'id', 'integration_id',
        'is_3d_secure', 'is_auth', 'is_capture', 'is_refunded', 'is_standalone_payment', 'is_voided', 'order.id', 'owner',
        'pending', 'source_data.pan', 'source_data.sub_type', 'source_data.type', 'success',
    ];

    public static function configured(): bool
    {
        $c = config('services.paymob');
        return filled($c['secret_key']) && filled($c['public_key']) && filled($c['integration_id']) && filled($c['hmac_secret']);
    }

    public function checkoutUrl(Payment $payment): string
    {
        $c = config('services.paymob');
        $student = $payment->application->student;
        $names = preg_split('/\s+/u', trim($student->name), 2);
        $cents = (int) round($payment->amount * 100);

        $response = Http::withHeaders(['Authorization' => 'Token ' . $c['secret_key']])
            ->timeout(20)->acceptJson()
            ->post($c['base_url'] . '/v1/intention/', [
                'amount'            => $cents,
                'currency'          => $c['currency'],
                'payment_methods'   => [(int) $c['integration_id']],
                'items'             => [['name' => 'رسوم السكن الجامعي', 'amount' => $cents, 'quantity' => 1]],
                'billing_data'      => [
                    'first_name'   => $names[0],
                    'last_name'    => $names[1] ?? $names[0],
                    'email'        => $student->email,
                    'phone_number' => $student->phone ?? '01000000000',
                ],
                'special_reference' => $this->reference($payment),
                'notification_url'  => route('webhooks.paymob'),
                'redirection_url'   => route('student.payment.return'),
            ])->throw();

        return $c['base_url'] . '/unifiedcheckout/?' . http_build_query([
            'publicKey' => $c['public_key'], 'clientSecret' => $response->json('client_secret'),
        ]);
    }

    public function validSignature(array $tx, ?string $hmac): bool
    {
        $secret = config('services.paymob.hmac_secret');
        if (blank($secret) || blank($hmac)) {
            return false;
        }
        return hash_equals($this->sign($tx), strtolower($hmac));
    }

    public function sign(array $tx): string
    {
        $message = implode('', array_map(function ($key) use ($tx) {
            $v = data_get($tx, $key);
            return is_bool($v) ? ($v ? 'true' : 'false') : (string) $v;
        }, self::HMAC_FIELDS));

        return hash_hmac('sha512', $message, (string) config('services.paymob.hmac_secret'));
    }

    public function paymentFor(array $tx): ?Payment
    {
        $ref = (string) data_get($tx, 'order.merchant_order_id');
        return preg_match('/^HOUSING-(\d+)$/', $ref, $m) ? Payment::where('method', 'online')->find($m[1]) : null;
    }

    private function reference(Payment $payment): string
    {
        return 'HOUSING-' . $payment->id;
    }
}
