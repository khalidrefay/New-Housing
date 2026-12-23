<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\HousingTestCase;

/** مراجعة المالية للإيصالات. رفع الإيصال والدفع الإلكتروني في بوابة الطالب (student-portal) */
class PaymentTest extends HousingTestCase
{
    private User $user;
    private Application $app_;

    protected function setUp(): void
    {
        parent::setUp();
        config(['housing.student_portal_url' => 'https://portal.test']);
        $this->user = $this->student();
        $this->app_ = $this->application($this->user, 'pending_payment', ['payment_due_at' => now()->addDays(3)]);
    }

    /** إيصال كما ترفعه بوابة الطالب: في المجلد المشترك */
    private function receipt(): Payment
    {
        Storage::disk('shared')->put($path = 'receipts/r' . Payment::count() . '.pdf', '%PDF-1.4 test');
        return Payment::create(['application_id' => $this->app_->id, 'amount' => 3000, 'method' => 'manual', 'status' => 'receipt_uploaded', 'receipt_path' => $path]);
    }

    public function test_receipt_reject_then_confirm(): void
    {
        $first = $this->receipt();
        $this->actingAs($this->user)->get("/admin/payments/{$first->id}/receipt")->assertForbidden();
        $this->actingAs($this->staff('finance', 'sharm'))->get("/admin/payments/{$first->id}/receipt")->assertNotFound();

        $finance = $this->staff('finance');
        $this->actingAs($finance)->get("/admin/payments/{$first->id}/receipt")->assertOk();
        $this->patch("/admin/payments/{$first->id}/reject", ['rejection_reason' => 'غير واضح'])->assertSessionHas('success');
        $this->assertSame(['rejected', 'pending_payment'], [$first->fresh()->status, $this->app_->fresh()->status]);
        Notification::assertSentTo($this->user, SystemNotification::class, fn ($n) => $n->url === 'https://portal.test/payment');

        $second = $this->receipt();
        $this->assertTrue($this->app_->fresh()->payment->is($second));
        $this->patch("/admin/payments/{$first->id}/confirm")->assertSessionHas('error');   // المرفوض لا يُؤكَّد
        $this->patch("/admin/payments/{$second->id}/confirm")->assertSessionHas('success');
        $this->assertSame('payment_confirmed', $this->app_->fresh()->status);
        $this->get('/admin/payments')->assertOk();
    }

    public function test_older_receipts_on_the_private_disk_still_open(): void
    {
        Storage::disk('local')->put('receipts/old.png', 'x');
        $p = Payment::create(['application_id' => $this->app_->id, 'amount' => 3000, 'method' => 'manual', 'status' => 'receipt_uploaded', 'receipt_path' => 'receipts/old.png']);
        $this->actingAs($this->staff('finance'))->get("/admin/payments/{$p->id}/receipt")->assertOk();
    }

    public function test_confirm_never_downgrades_an_application(): void
    {
        $p = $this->receipt();
        $this->app_->update(['status' => 'rejected']);
        $this->actingAs($this->staff('finance'))->patch("/admin/payments/{$p->id}/confirm")->assertSessionHas('error');
        $this->assertSame(['rejected', 'receipt_uploaded'], [$this->app_->fresh()->status, $p->fresh()->status]);
    }

    public function test_reminder_links_to_the_student_portal(): void
    {
        $this->artisan('payments:remind')->assertSuccessful();
        Notification::assertNotSentTo($this->user, SystemNotification::class);
        $this->app_->update(['payment_due_at' => now()->addHours(10)]);
        $this->artisan('payments:remind');
        Notification::assertSentToTimes($this->user, SystemNotification::class, 1);
        Notification::assertSentTo($this->user, SystemNotification::class, fn ($n) => $n->url === 'https://portal.test/payment');
    }
}
