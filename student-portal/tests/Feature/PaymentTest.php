<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\SystemNotification;
use App\Services\PaymobGateway;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\PortalTestCase;

class PaymentTest extends PortalTestCase
{
    private User $user;
    private Application $app_;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->student();
        $this->app_ = $this->application($this->user, 'pending_payment', ['payment_due_at' => now()->addDays(3)]);
        config(['services.paymob' => ['base_url' => 'https://pay.test', 'secret_key' => 'sk', 'public_key' => 'pk', 'integration_id' => '55', 'hmac_secret' => 'hs', 'currency' => 'EGP']]);
    }

    private function upload()
    {
        return $this->actingAs($this->user)->post('/payment/receipt', ['receipt' => UploadedFile::fake()->create('r.pdf', 20, 'application/pdf')]);
    }

    public function test_receipt_goes_to_the_shared_folder_and_alerts_finance(): void
    {
        $this->upload()->assertSessionHas('success');
        $p = Payment::sole();
        $this->assertSame(['receipt_uploaded', 3000.0], [$p->status, (float) $p->amount]);
        Storage::disk('shared')->assertExists($p->receipt_path);
        Notification::assertSentTo($this->staff('finance'), SystemNotification::class,
            fn ($n) => $n->url === 'https://admin.test/admin/payments?status=receipt_uploaded');
        Notification::assertNotSentTo($this->staff('finance', 'sharm'), SystemNotification::class);

        $this->upload()->assertSessionHas('error');   // إيصال قيد المراجعة
        $this->assertSame(1, Payment::count());
        $this->assertCount(1, Storage::disk('shared')->allFiles('receipts'));

        // رفضته المالية (من تطبيق الإدارة): يظهر السبب ويُسمح بإيصال جديد
        $p->update(['status' => 'rejected', 'rejection_reason' => 'غير واضح']);
        $this->get('/payment')->assertSee('غير واضح');
        $this->upload()->assertSessionHas('success');
        $this->assertTrue($this->app_->fresh()->payment->is(Payment::latest('id')->first()));
    }

    public function test_cannot_pay_when_not_accepted_or_overdue(): void
    {
        foreach ([['status' => 'waitlisted'], ['status' => 'pending_payment', 'payment_due_at' => now()->subHour()]] as $state) {
            $this->app_->update($state);
            $this->upload()->assertSessionHas('error');
        }
        $this->assertSame(0, Payment::count());
        $this->assertSame([], Storage::disk('shared')->allFiles('receipts'));
    }

    private function tx(Payment $p, array $o = []): array
    {
        return array_replace_recursive([
            'id' => 991, 'amount_cents' => 300000, 'created_at' => '2026-12-21T10:00:00', 'currency' => 'EGP', 'error_occured' => false,
            'has_parent_transaction' => false, 'integration_id' => 55, 'is_3d_secure' => true, 'is_auth' => false, 'is_capture' => false,
            'is_refunded' => false, 'is_standalone_payment' => true, 'is_voided' => false, 'order' => ['id' => 7, 'merchant_order_id' => "HOUSING-{$p->id}"],
            'owner' => 1, 'pending' => false, 'source_data' => ['pan' => '2346', 'sub_type' => 'MasterCard', 'type' => 'card'], 'success' => true,
        ], $o);
    }

    private function webhook(array $tx, ?string $hmac = null)
    {
        auth()->logout();
        return $this->postJson('/webhooks/paymob?hmac=' . ($hmac ?? app(PaymobGateway::class)->sign($tx)), ['type' => 'TRANSACTION', 'obj' => $tx]);
    }

    private function startOnline(): Payment
    {
        Http::fake(['pay.test/*' => Http::response(['client_secret' => 'cs_1'])]);
        $this->actingAs($this->user)->post('/payment/online')->assertRedirect('https://pay.test/unifiedcheckout/?publicKey=pk&clientSecret=cs_1');
        return Payment::latest('id')->first();
    }

    public function test_online_payment_is_confirmed_by_signed_webhook_only(): void
    {
        $p = $this->startOnline();
        Http::assertSent(fn ($r) => $r['amount'] === 300000 && $r['special_reference'] === "HOUSING-{$p->id}" && $r->hasHeader('Authorization', 'Token sk')
            && $r['notification_url'] === url('/webhooks/paymob') && $r['redirection_url'] === url('/payment/return'));
        $this->assertSame('processing', $p->status);

        $this->get('/payment/return?success=true')->assertRedirect(route('student.payment.show'));   // الرجوع لا يؤكد شيئاً
        $this->assertSame('processing', $p->fresh()->status);

        $this->webhook($this->tx($p), 'forged')->assertForbidden();
        $this->webhook($this->tx($p, ['amount_cents' => 100]))->assertOk();   // مبلغ ناقص
        $this->assertSame('processing', $p->fresh()->status);

        $this->webhook($this->tx($p))->assertOk();
        $this->webhook($this->tx($p))->assertOk();   // إشعار مكرر
        $this->assertSame(['confirmed', '991'], [$p->fresh()->status, $p->fresh()->transaction_id]);
        $this->assertSame('payment_confirmed', $this->app_->fresh()->status);
        Notification::assertSentTo($this->user, SystemNotification::class, fn ($n) => $n->title === 'تم تأكيد الدفع');

        $this->webhook($this->tx($p, ['success' => false]))->assertOk();      // إشعار فشل متأخر
        $this->assertSame('confirmed', $p->fresh()->status);
    }

    public function test_money_after_cancellation_alerts_staff_without_reviving_the_application(): void
    {
        $p = $this->startOnline();
        $this->app_->update(['status' => 'rejected']);
        $this->webhook($this->tx($p))->assertOk();
        $this->assertSame(['confirmed', 'rejected'], [$p->fresh()->status, $this->app_->fresh()->status]);
        Notification::assertSentTo($this->staff('finance'), SystemNotification::class, fn ($n) => $n->title === 'دفعة تحتاج مراجعة');
    }

    public function test_failed_online_payment_can_be_retried(): void
    {
        $p = $this->startOnline();
        $this->webhook($this->tx($p, ['success' => false]))->assertOk();
        $this->assertSame('failed', $p->fresh()->status);
        $retry = $this->startOnline();
        $this->assertNotSame($p->id, $retry->id);
        $this->webhook($this->tx($retry))->assertOk();
        $this->assertSame('payment_confirmed', $this->app_->fresh()->status);
    }

    public function test_gateway_outage_is_reported_to_student(): void
    {
        Http::fake(['pay.test/*' => Http::response('down', 500)]);
        $this->actingAs($this->user)->post('/payment/online')->assertSessionHas('error');
        $this->assertSame('failed', Payment::sole()->status);
    }

    public function test_online_option_hidden_and_webhook_closed_without_keys(): void
    {
        config(['services.paymob.secret_key' => null, 'services.paymob.hmac_secret' => null]);
        $this->actingAs($this->user)->get('/payment')->assertOk()->assertDontSee('ادفع الآن');
        $this->post('/payment/online')->assertNotFound();
        $this->webhook(['id' => 1])->assertForbidden();
    }
}
