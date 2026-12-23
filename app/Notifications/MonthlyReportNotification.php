<?php
namespace App\Notifications;

use App\Services\ReportExporter;
use App\Services\ReportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** التقرير الشهري للمشرف مرفقاً PDF */
class MonthlyReportNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $month) {}

    public function via(object $notifiable): array { return ['database', 'mail']; }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => "التقرير الشهري {$this->month}", 'body' => 'تقرير عماراتك عن الشهر الماضي جاهز.',
            'url'   => route('supervisor.reports.monthly', ['month' => $this->month], false),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $report = app(ReportService::class)->supervisorMonthly($notifiable->supervisedBuildings()->get(), $this->month);

        return (new MailMessage)->subject("التقرير الشهري {$this->month}")->view('mail.message', [
            'name' => $notifiable->name, 'title' => "التقرير الشهري {$this->month}",
            'lines' => ['مرفق تقرير الحضور والشكاوى وتغييرات عماراتك عن الشهر الماضي.'],
            'actionUrl' => route('supervisor.reports.monthly', ['month' => $this->month]), 'actionText' => 'عرض التقرير',
        ])->attachData(app(ReportExporter::class)->pdf($report), "report-{$this->month}.pdf", ['mime' => 'application/pdf']);
    }
}
