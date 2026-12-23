<?php
namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** يُرسَل فوراً (بدون queue) لأن الطالب ينتظره على الشاشة */
class VerificationCodeNotification extends Notification
{
    public function __construct(public string $code, public int $minutes) {}

    public function via(object $notifiable): array { return ['mail']; }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('كود تفعيل حسابك في نظام السكن')->view('mail.message', [
            'name' => $notifiable->name, 'title' => 'كود تفعيل الحساب', 'code' => $this->code,
            'lines' => ["استخدم الكود التالي لتفعيل حسابك. الكود صالح لمدة {$this->minutes} دقيقة.", 'إذا لم تُنشئ هذا الحساب فتجاهل الرسالة.'],
        ]);
    }
}
