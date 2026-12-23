<?php
namespace App\Services;

use App\Models\Complaint;
use App\Models\ComplaintComment;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * ما يفعله الطالب في الشكاوى: الإنشاء، التعليق، تأكيد الحل أو إعادة الفتح.
 * الموظفون يُخطَرون بروابط إلى تطبيق الإدارة.
 */
class ComplaintService
{
    /** @param \Illuminate\Http\UploadedFile[] $images */
    public function create(User $reporter, array $data, array $images = []): Complaint
    {
        $complaint = Complaint::create([
            'user_id'     => $reporter->id,
            'building_id' => $data['building_id'],
            'room_id'     => $data['room_id'] ?? null,
            'type'        => $data['type'],
            'priority'    => $data['priority'] ?? 'normal',
            'title'       => $data['title'],
            'body'        => $data['body'],
            'images'      => array_map(fn ($f) => $f->store('complaints', 'shared'), array_values($images)),
            'status'      => 'open',
        ]);

        if ($supervisor = $complaint->building->supervisor) {
            $supervisor->notify(new SystemNotification('شكوى جديدة في ' . $complaint->building->name, "{$reporter->name}: {$complaint->title}",
                $this->adminUrl("/supervisor/complaints/{$complaint->id}")));
        }
        $admins = User::role('housing_admin')->where('is_active', true)->where('branch_id', $complaint->building->branch_id)->get();
        Notification::send($admins, new SystemNotification('شكوى جديدة', "{$complaint->building->name}: {$complaint->title}",
            $this->adminUrl("/admin/complaints/{$complaint->id}"), mail: false));

        return $complaint;
    }

    /** الطالب يؤكد الحل (closed) أو يعيد فتح الشكوى (in_progress) */
    public function changeStatus(Complaint $complaint, User $actor, string $status): void
    {
        if ($complaint->status === $status) {
            return;
        }
        $complaint->update([
            'status'    => $status,
            'closed_at' => $status === 'closed' ? now() : null,
        ]);
        $this->notifySupervisor($complaint, 'تحديث على الشكوى',
            "«{$complaint->title}» أصبحت: {$complaint->status_arabic} (بواسطة الطالب {$actor->name}).");
    }

    public function comment(Complaint $complaint, User $author, string $body): ComplaintComment
    {
        return DB::transaction(function () use ($complaint, $author, $body) {
            $comment = $complaint->comments()->create(['user_id' => $author->id, 'body' => $body]);
            $this->notifySupervisor($complaint, 'تعليق جديد على الشكوى', "{$author->name} على «{$complaint->title}»: " . str($body)->limit(150));
            return $comment;
        });
    }

    private function notifySupervisor(Complaint $complaint, string $title, string $body): void
    {
        $complaint->building->supervisor?->notify(new SystemNotification($title, $body,
            $this->adminUrl("/supervisor/complaints/{$complaint->id}"), mail: false));
    }

    private function adminUrl(string $path): string
    {
        return config('housing.admin_url') . $path;
    }
}
