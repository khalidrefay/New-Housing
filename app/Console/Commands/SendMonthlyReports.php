<?php
namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\MonthlyReportNotification;
use Illuminate\Console\Command;

class SendMonthlyReports extends Command
{
    protected $signature   = 'reports:send-monthly {--month= : بصيغة YYYY-MM، والافتراضي الشهر الماضي}';
    protected $description = 'إرسال التقرير الشهري لكل مشرف لديه عمارة';

    public function handle(): int
    {
        $month = $this->option('month') ?: now()->subMonthNoOverflow()->format('Y-m');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $this->error('صيغة الشهر غير صحيحة (YYYY-MM)');
            return self::FAILURE;
        }

        $supervisors = User::role('supervisor')->where('is_active', true)->whereHas('supervisedBuildings')->get();
        $supervisors->each(fn ($u) => $u->notify(new MonthlyReportNotification($month)));
        $this->info("تم إرسال تقرير {$month} إلى {$supervisors->count()} مشرف");
        return self::SUCCESS;
    }
}
