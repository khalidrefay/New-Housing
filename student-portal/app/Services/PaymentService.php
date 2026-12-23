<?php
namespace App\Services;

use App\Models\Application;
use App\Models\HousingSeason;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * دورة الدفع كاملة. كل محاولة دفع = سجل مستقل في payments (للمراجعة المستقبلية)،
 * و Application::payment() يرجع آخر محاولة.
 */
class PaymentService
{
    public function __construct(private PaymobGateway $gateway) {}

    /** رسوم الموسم المرتبط بالطلب (أو الموسم الفعّال إن لم يُحدَّد) */
    public function amountFor(Application $app): float
    {
        return (float) ($app->season?->fee_amount ?? HousingSeason::active()?->fee_amount ?? 0);
    }

    /** سبب عدم إمكانية الدفع الآن، أو null إن كان متاحاً */
    public function blockedReason(Application $app): ?string
    {
        return match (true) {
            $app->status !== 'pending_payment'                      => 'الدفع غير متاح في الحالة الحالية للطلب',
            (bool) $app->payment_due_at?->isPast()                  => 'انتهت مهلة الدفع. تواصل مع إدارة السكن لتمديدها',
            $this->amountFor($app) <= 0                             => 'لم تُحدَّد رسوم هذا الموسم بعد. تواصل مع إدارة السكن',
            $app->payment?->status === 'receipt_uploaded'           => 'تم رفع إيصالك وهو قيد المراجعة',
            default                                                 => null,
        };
    }

    /** يبدأ دفعاً إلكترونياً ويرجع رابط صفحة الدفع */
    public function startOnline(Application $app): string
    {
        $payment = $this->createAttempt($app, ['method' => 'online', 'status' => 'processing']);

        try {
            return $this->gateway->checkoutUrl($payment->load('application.student'));
        } catch (\Throwable $e) {
            report($e);
            $payment->update(['status' => 'failed']);
            throw new \DomainException('تعذّر الاتصال ببوابة الدفع. حاول مرة أخرى أو ارفع إيصال الدفع');
        }
    }

    public function uploadReceipt(Application $app, UploadedFile $file): Payment
    {
        $path = $file->store('receipts', 'shared');   // المجلد المشترك الخاص: تعرضه لوحة الإدارة للمالية فقط

        try {
            $payment = $this->createAttempt($app, ['method' => 'manual', 'status' => 'receipt_uploaded', 'receipt_path' => $path]);
        } catch (\Throwable $e) {
            Storage::disk('shared')->delete($path);
            throw $e;
        }

        $reviewers = User::role(['housing_admin', 'finance'])->where('is_active', true)->where('branch_id', $app->branch_id)->get();
        Notification::send($reviewers, new SystemNotification('إيصال دفع جديد', "رفع {$app->student->name} إيصال دفع ينتظر المراجعة.",
            config('housing.admin_url') . '/admin/payments?status=receipt_uploaded', mail: false));

        return $payment;
    }

    /** تأكيد الدفع الإلكتروني بعد إشعار البوابة. لا يغيّر حالة الطلب إلا إذا كان ينتظر الدفع فعلاً
     *  (التأكيد اليدوي للإيصالات يتم من تطبيق الإدارة) */
    public function confirm(Payment $payment, string $transactionId): void
    {
        DB::transaction(function () use ($payment, $transactionId) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            if ($payment->status === 'confirmed') {
                return;   // البوابة قد تكرر نفس الإشعار
            }
            $app = Application::lockForUpdate()->findOrFail($payment->application_id);
            $payment->update([
                'status' => 'confirmed', 'confirmed_at' => now(), 'rejection_reason' => null, 'transaction_id' => $transactionId,
            ]);

            if ($app->status === 'pending_payment') {
                $app->update(['status' => 'payment_confirmed', 'payment_due_at' => null]);
                return;
            }

            // وصل المال من البوابة بعد إلغاء الطلب أو بعد تأكيد دفعة أخرى: يحتاج قراراً بشرياً (استرداد؟)
            Log::warning('Payment confirmed for an application that is not awaiting payment', ['payment' => $payment->id, 'application' => $app->id, 'status' => $app->status]);
            $admins = User::role(['housing_admin', 'finance'])->where('is_active', true)->where('branch_id', $app->branch_id)->get();
            Notification::send($admins, new SystemNotification('دفعة تحتاج مراجعة', "وصلت دفعة إلكترونية للطلب #{$app->id} وحالته «{$app->status_arabic}». راجع إمكانية الاسترداد.",
                config('housing.admin_url') . '/admin/payments'));
        });
    }

    /** نتيجة عملية من البوابة (بعد التحقق من التوقيع) */
    public function handleGatewayResult(array $tx): void
    {
        $payment = $this->gateway->paymentFor($tx);
        if (!$payment) {
            Log::warning('Paymob webhook for unknown payment', ['transaction' => $tx['id'] ?? null]);
            return;
        }
        // عمليات الاسترداد والإلغاء ليست سداداً جديداً
        if (!empty($tx['is_refunded']) || !empty($tx['is_voided']) || !empty($tx['has_parent_transaction']) || !empty($tx['pending'])) {
            return;
        }

        if (!empty($tx['success'])) {
            $expected = (int) round($payment->amount * 100);
            if ((int) $tx['amount_cents'] !== $expected || ($tx['currency'] ?? '') !== config('services.paymob.currency')) {
                Log::error('Paymob amount mismatch', ['payment' => $payment->id, 'expected' => $expected, 'got' => $tx['amount_cents']]);
                return;
            }
            $this->confirm($payment, (string) $tx['id']);
        } elseif ($payment->status === 'processing') {
            $payment->update(['status' => 'failed', 'transaction_id' => (string) $tx['id']]);
            $payment->application->student->notify(new SystemNotification('فشل الدفع الإلكتروني',
                'لم تكتمل عملية الدفع. يمكنك إعادة المحاولة أو رفع إيصال دفع.', route('student.payment.show', absolute: false)));
        }
    }

    private function createAttempt(Application $app, array $attributes): Payment
    {
        return DB::transaction(function () use ($app, $attributes) {
            $app = Application::lockForUpdate()->findOrFail($app->id);
            if ($reason = $this->blockedReason($app)) {
                throw new \DomainException($reason);
            }
            return Payment::create($attributes + ['application_id' => $app->id, 'amount' => $this->amountFor($app)]);
        });
    }
}
