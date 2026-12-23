<?php
namespace App\Services;

use App\Models\Complaint;
use App\Models\ComplaintComment;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** إنشاء الشكاوى ومتابعتها: الحالات، التعليقات، زمن الاستجابة، والإشعارات */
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

        $supervisor = $complaint->building->supervisor;
        if ($supervisor && $supervisor->id !== $reporter->id) {
            $supervisor->notify(new SystemNotification('شكوى جديدة في ' . $complaint->building->name, "{$reporter->name}: {$complaint->title}",
                route('supervisor.complaints.show', $complaint, false)));
        }
        $admins = User::role('housing_admin')->where('is_active', true)->where('branch_id', $complaint->building->branch_id)->get();
        Notification::send($admins, new SystemNotification('شكوى جديدة', "{$complaint->building->name}: {$complaint->title}",
            route('admin.complaints.show', $complaint, false), mail: false));

        return $complaint;
    }

    public function changeStatus(Complaint $complaint, User $actor, string $status, array $extra = []): void
    {
        $changed = $complaint->status !== $status;

        $complaint->update($extra + [
            'status'            => $status,
            'closed_at'         => in_array($status, ['closed', 'rejected'], true) ? ($changed ? now() : $complaint->closed_at) : null,
            'first_response_at' => $complaint->first_response_at ?? ($status !== 'open' && $actor->id !== $complaint->user_id ? now() : null),
        ]);

        if ($changed) {
            $body = "شكواك «{$complaint->title}» أصبحت: {$complaint->status_arabic}."
                . ($complaint->status === 'pending_feedback' ? ' يُرجى تأكيد حل المشكلة أو إعادة فتحها.' : '')
                . ($complaint->admin_note ? " ملاحظة: {$complaint->admin_note}" : '');
            $this->notifyOthers($complaint, $actor, 'تحديث على الشكوى', $body);
        }
    }

    public function comment(Complaint $complaint, User $author, string $body): ComplaintComment
    {
        return DB::transaction(function () use ($complaint, $author, $body) {
            $comment = $complaint->comments()->create(['user_id' => $author->id, 'body' => $body]);
            if (!$complaint->first_response_at && $author->id !== $complaint->user_id) {
                $complaint->update(['first_response_at' => now()]);
            }
            $this->notifyOthers($complaint, $author, 'تعليق جديد على الشكوى', "{$author->name} على «{$complaint->title}»: " . str($body)->limit(150));
            return $comment;
        });
    }

    /** يُخطر مقدّم الشكوى ومشرف العمارة، ما عدا من قام بالإجراء */
    private function notifyOthers(Complaint $complaint, User $actor, string $title, string $body): void
    {
        collect([$complaint->reporter, $complaint->building->supervisor])
            ->filter()->unique('id')->reject(fn ($u) => $u->id === $actor->id)
            ->each(fn ($u) => $u->notify(new SystemNotification($title, $body,
                $u->isStudent() ? config('housing.student_portal_url') . "/complaints/{$complaint->id}" : route('supervisor.complaints.show', $complaint, false),
                mail: $u->id === $complaint->user_id)));
    }
}
