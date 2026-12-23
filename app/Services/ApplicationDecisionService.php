<?php
namespace App\Services;

use App\Models\Application;
use App\Models\Bed;
use App\Support\BranchContext;
use Illuminate\Support\Facades\DB;

/** القرارات اليدوية على الطلبات (فردي وجماعي): تُوسَم "يدوي" فلا يغيّرها محرك القبول لاحقاً */
class ApplicationDecisionService
{
    public const STATUSES = [
        'pending_payment' => 'قبول (ينتظر الدفع)',
        'waitlisted'      => 'قائمة انتظار',
        'rejected'        => 'رفض',
        'submitted'       => 'إعادة للمراجعة (يعيد تقييمه المحرك)',
        'draft'           => 'فتح الطلب للطالب ليعدّله',
    ];

    public function __construct(private DistributionService $distribution) {}

    /**
     * @return string|null تحذير (مثلاً: لا توجد مقاعد فارغة) أو null
     * @throws \DomainException
     */
    public function decide(Application $app, string $status, ?string $reason = null, ?int $adminId = null, ?int $paymentDays = null): ?string
    {
        $status = $status === 'accepted' ? 'pending_payment' : $status;
        if (!array_key_exists($status, self::STATUSES)) {
            throw new \DomainException('حالة غير صالحة');
        }
        if ($app->status === 'draft') {
            throw new \DomainException('الطلب ما زال مسودة لدى الطالب ولم يُرسَل بعد');
        }
        if ($status === 'draft' && in_array($app->status, ['payment_confirmed', 'accepted'], true)) {
            throw new \DomainException('لا يمكن فتح الطلب للتعديل بعد تأكيد الدفع');
        }
        if ($status === 'rejected' && !filled($reason)) {
            throw new \DomainException('سبب الرفض مطلوب');
        }
        if (Bed::where('user_id', $app->user_id)->exists() && $status !== 'pending_payment') {
            throw new \DomainException("الطالب {$app->student?->name} مُسكَّن في غرفة؛ أزِله من الغرفة أولاً من شاشة التوزيع اليدوي");
        }

        $gender  = $app->student?->gender;
        $warning = null;

        DB::transaction(function () use ($app, $status, $reason, $adminId, $paymentDays, $gender, &$warning) {
            $wasCommitted = in_array($app->status, ['pending_payment', 'payment_confirmed', 'accepted'], true);

            match ($status) {
                'pending_payment' => $this->accept($app, $adminId, $paymentDays, $wasCommitted, $gender, $warning),
                'waitlisted'      => $app->update([
                    'status' => 'waitlisted', 'waitlist_position' => null, 'payment_due_at' => null,
                    'rejection_reason' => null, 'decision_source' => 'manual',
                    'reviewed_by' => $adminId, 'reviewed_at' => now(),
                ]),
                'rejected'        => $app->update([
                    'status' => 'rejected', 'waitlist_position' => null, 'payment_due_at' => null,
                    'rejection_reason' => $reason, 'decision_source' => 'manual',
                    'reviewed_by' => $adminId, 'reviewed_at' => now(),
                ]),
                'submitted'       => $app->update([
                    'status' => 'submitted', 'waitlist_position' => null, 'payment_due_at' => null,
                    'rejection_reason' => null, 'decision_source' => 'auto',
                    'reviewed_by' => $adminId, 'reviewed_at' => now(),
                ]),
                // ملاحظة الأدمن (إن وُجدت) تظهر للطالب أعلى النموذج
                'draft'           => $app->update([
                    'status' => 'draft', 'waitlist_position' => null, 'payment_due_at' => null,
                    'rejection_reason' => $reason, 'decision_source' => 'auto',
                    'reviewed_by' => $adminId, 'reviewed_at' => now(),
                ]),
            };

            if ($gender) {
                $this->distribution->renumberWaitlist($gender);
            }
        });

        return $warning;
    }

    /** تغيير فئة المتقدم (جديد/قديم) يدوياً — تُستخدم في التصحيح */
    public function setKind(Application $app, ?string $kind): void
    {
        $app->update(['applicant_type' => in_array($kind, ['new', 'old'], true) ? $kind : null]);
        if ($app->status === 'waitlisted' && $app->student?->gender) {
            $app->update(['waitlist_position' => null]);
            $this->distribution->renumberWaitlist($app->student->gender);
        }
    }

    private function accept(Application $app, ?int $adminId, ?int $days, bool $wasCommitted, ?string $gender, ?string &$warning): void
    {
        if (!$wasCommitted && $gender && BranchContext::id() !== null && $this->distribution->capacity($gender) <= 0) {
            $warning = 'لا توجد مقاعد فارغة حالياً لهذا الجنس؛ تم القبول لكن قد لا يتوفر له سرير عند التوزيع.';
        }
        $this->distribution->moveToPayment($app, $days, $adminId, manual: true);
    }
}
