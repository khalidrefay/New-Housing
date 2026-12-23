<?php
namespace App\Policies;

use App\Models\Complaint;
use App\Models\User;

/** في بوابة الطالب: لا يرى الطالب إلا شكاواه */
class ComplaintPolicy
{
    public function view(User $user, Complaint $complaint): bool
    {
        return $complaint->user_id === $user->id;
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
