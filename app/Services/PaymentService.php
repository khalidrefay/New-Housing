<?php
namespace App\Services;

use App\Models\Application;
use App\Models\Payment;
use App\Notifications\SystemNotification;
use Illuminate\Support\Facades\DB;

/**
 * مراجعة الدفع من الإدارة: تأكيد الإيصال أو رفضه.
 * رفع الإيصال والدفع الإلكتروني (Paymob) في بوابة الطالب. كل محاولة دفع = سجل مستقل في payments،
 * و Application::payment() يرجع آخر محاولة.
 */
class PaymentService
{
    /** تأكيد إيصال رفعه الطالب. لا يغيّر حالة الطلب إلا إذا كان ينتظر الدفع فعلاً */
    public function confirm(Payment $payment, int $adminId): void
    {
        DB::transaction(function () use ($payment, $adminId) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            if ($payment->status !== 'receipt_uploaded') {
                throw new \DomainException('لا يمكن تأكيد هذه الدفعة في حالتها الحالية');
            }

            $app = Application::lockForUpdate()->findOrFail($payment->application_id);
            if ($app->status !== 'pending_payment') {
                throw new \DomainException("لا يمكن تأكيد الدفع: حالة الطلب الآن «{$app->status_arabic}»");
            }

            $payment->update(['status' => 'confirmed', 'confirmed_by' => $adminId, 'confirmed_at' => now(), 'rejection_reason' => null]);
            $app->update(['status' => 'payment_confirmed', 'payment_due_at' => null]);
        });
    }

    public function reject(Payment $payment, string $reason): void
    {
        DB::transaction(function () use ($payment, $reason) {
            $payment = Payment::with('application.student')->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status !== 'receipt_uploaded') {
                throw new \DomainException('لا يمكن رفض هذه الدفعة في حالتها الحالية');
            }
            $payment->update(['status' => 'rejected', 'rejection_reason' => $reason]);
            $payment->application->student->notify(new SystemNotification('تم رفض إيصال الدفع',
                "تم رفض الإيصال الذي رفعته. السبب: {$reason}. يُرجى رفع إيصال صحيح.", config('housing.student_portal_url') . '/payment'));
        });
    }
}
