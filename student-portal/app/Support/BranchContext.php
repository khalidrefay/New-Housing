<?php
namespace App\Support;

use App\Models\Branch;
use Illuminate\Support\Facades\Auth;

/**
 * الفرع الحالي الذي تُفلتر عليه كل البيانات:
 *  - مستخدم عادي: فرعه دائماً (ومن غير فرع لا يرى شيئاً: fail closed)
 *  - سوبر أدمن: الفرع المختار من القائمة الجانبية، وإن لم يختر فكل الفروع (null)
 */
class BranchContext
{
    public const SESSION_KEY = 'branch_id';

    public static function id(): ?int
    {
        $user = Auth::user();
        if (!$user) {
            return null;                       // سيدر / كونسول / ضيف: بلا فلترة
        }
        if ($user->hasRole('super_admin')) {
            $id = session(self::SESSION_KEY);
            return $id ? (int) $id : null;
        }
        return (int) ($user->branch_id ?? 0);  // 0 ⇒ لا يطابق أي فرع
    }

    public static function isSuper(): bool
    {
        return (bool) Auth::user()?->hasRole('super_admin');
    }

    public static function current(): ?Branch
    {
        $id = self::id();
        return $id ? Branch::find($id) : null;
    }

    public static function set(?int $branchId): void
    {
        $branchId ? session([self::SESSION_KEY => $branchId]) : session()->forget(self::SESSION_KEY);
    }
}
