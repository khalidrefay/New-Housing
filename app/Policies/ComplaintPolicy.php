<?php
namespace App\Policies;

use App\Models\Complaint;
use App\Models\User;

class ComplaintPolicy
{
    /** صاحب الشكوى، أو مشرف عمارتها، أو أدمن (النموذج نفسه مفلتر بالفرع) */
    public function view(User $user, Complaint $complaint): bool
    {
        return $complaint->user_id === $user->id
            || $complaint->building?->supervisor_id === $user->id
            || $user->can('complaints.view-all');
    }

    public function comment(User $user, Complaint $complaint): bool
    {
        return !$complaint->isFinished() && $this->view($user, $complaint);
    }

    /** تأكيد الحل أو إعادة الفتح */
    public function feedback(User $user, Complaint $complaint): bool
    {
        return $complaint->user_id === $user->id && $complaint->status === 'pending_feedback';
    }
}
