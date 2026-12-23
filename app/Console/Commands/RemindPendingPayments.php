<?php
namespace App\Console\Commands;

use App\Models\Application;
use App\Notifications\SystemNotification;
use Illuminate\Console\Command;

class RemindPendingPayments extends Command
{
    protected $signature   = 'payments:remind';
    protected $description = 'تذكير الطلاب الذين تنتهي مهلة دفعهم خلال 24 ساعة ولم يدفعوا';

    public function handle(): int
    {
        $apps = Application::with('student', 'payment')->where('status', 'pending_payment')
            ->whereBetween('payment_due_at', [now(), now()->addDay()])->get()
            ->reject(fn ($a) => $a->payment?->status === 'receipt_uploaded');

        $apps->each(fn ($a) => $a->student?->notify(new SystemNotification('تذكير: مهلة الدفع تنتهي قريباً',
            "تنتهي مهلة سداد رسوم السكن في {$a->payment_due_at->format('Y-m-d H:i')}. بادر بالدفع حتى لا تفقد مكانك.",
            config('housing.student_portal_url') . '/payment')));

        $this->info("تم إرسال {$apps->count()} تذكير");
        return self::SUCCESS;
    }
}
