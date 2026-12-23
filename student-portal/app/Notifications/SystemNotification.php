<?php
namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** إشعار عام: داخل النظام دائماً، وبالإيميل اختيارياً */
class SystemNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param string $url مسار نسبي داخل النظام */
    public function __construct(
        public string $title,
        public string $body,
        public string $url = '/',
        public bool $mail = true,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return $this->mail ? ['database', 'mail'] : ['database'];
    }

    /** الإشعار الداخلي يُكتب فوراً، والإيميل فقط ينتظر الـ queue */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->title)->view('mail.message', [
            'name' => $notifiable->name, 'title' => $this->title, 'lines' => [$this->body],
            'actionUrl' => url($this->url), 'actionText' => 'فتح النظام',
        ]);
    }
}
