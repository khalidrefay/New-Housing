<?php
namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** بيانات الدخول للحسابات التي ينشئها الأدمن. الحمولة مشفّرة في الـ queue لاحتوائها على كلمة المرور */
class AccountCreatedNotification extends Notification implements ShouldQueue, ShouldBeEncrypted
{
    use Queueable;

    public function __construct(public string $password, public string $roleName)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array { return ['mail']; }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('بيانات الدخول إلى نظام السكن')->view('mail.message', [
            'name' => $notifiable->name, 'title' => 'تم إنشاء حسابك',
            'lines' => ["تم إنشاء حساب لك بصفة: {$this->roleName}.", "البريد: {$notifiable->email}", "كلمة المرور: {$this->password}"],
            'actionUrl' => route('login'), 'actionText' => 'تسجيل الدخول',
        ]);
    }
}
