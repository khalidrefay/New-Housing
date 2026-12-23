<?php
namespace App\Observers;

use App\Models\Application;
use App\Models\Bed;
use App\Notifications\SystemNotification;
use App\Services\DistributionService;

/** يُخطر الطالب عند كل تغيير في حالة طلبه، أياً كان المصدر (محرك القبول، قرار يدوي، توزيع، دفع) */
class ApplicationObserver
{
    public function updated(Application $app): void
    {
        if (!$app->wasChanged('status') || !$app->student) {
            return;
        }

        $message = match ($app->status) {
            'submitted'         => ['تم استلام طلبك', 'تم استلام طلب السكن الخاص بك وهو الآن قيد المراجعة.'],
            'pending_payment'   => ['تم قبولك مبدئياً — يُرجى سداد الرسوم', 'تم قبول طلبك مبدئياً وتوفّر مكان لك. يُرجى سداد رسوم السكن'
                . ($app->payment_due_at ? ' قبل ' . $app->payment_due_at->format('Y-m-d H:i') : '') . ' لتأكيد مكانك.'],
            'payment_confirmed' => ['تم تأكيد الدفع', 'تم تأكيد سداد رسوم السكن، وسيتم توزيعك على غرفة قريباً.'],
            'accepted'          => ['تم تسكينك في غرفة', 'تهانينا! تم تسكينك في: ' . $this->bedLabel($app)],
            'rejected'          => ['تم رفض طلب السكن', 'نأسف، تم رفض طلبك. السبب: ' . ($app->rejection_reason ?: 'غير محدد')],
            'waitlisted'        => ['أنت على قائمة الانتظار', 'طلبك مستوفٍ لكن لا توجد أماكن شاغرة حالياً. سنُخطرك فور توفر مكان، ولا يلزمك الدفع الآن.'],
            'draft'             => ['طلبك مفتوح للتعديل', 'أعادت الإدارة فتح طلبك لتعديله. عدّل البيانات ثم أعد إرساله.'
                . ($app->rejection_reason ? ' ملاحظة الإدارة: ' . $app->rejection_reason : '')],
        };

        // إشعار "تم الاستلام" يخص إرسال الطالب لطلبه فقط، لا إعادة الأدمن الطلب للمراجعة
        if ($app->status === 'submitted' && $app->getOriginal('status') !== 'draft') {
            $message = ['طلبك قيد المراجعة من جديد', 'أعادت الإدارة طلبك إلى مرحلة المراجعة.'];
        }

        // الرابط يفتح بوابة الطالب (تطبيق مستقل)
        $path = $app->status === 'pending_payment' ? '/payment' : '/dashboard';
        $app->student->notify(new SystemNotification($message[0], $message[1], config('housing.student_portal_url') . $path));
    }

    private function bedLabel(Application $app): string
    {
        $bed = Bed::with('room.apartment.floor.building')->where('user_id', $app->user_id)->first();
        return $bed ? app(DistributionService::class)->bedLabel($bed) : 'غرفتك';
    }
}
