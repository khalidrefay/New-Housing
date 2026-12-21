<?php
namespace App\Models\Concerns;

use App\Models\Branch;
use App\Models\Scopes\BranchScope;
use App\Support\BranchContext;

trait BelongsToBranch
{
    public static function bootBelongsToBranch(): void
    {
        static::addGlobalScope(new BranchScope(static::$branchIncludesGlobal ?? false));

        // السجل الجديد يأخذ فرع المستخدم الحالي ما لم يُحدَّد صراحةً
        static::creating(function ($model) {
            if ($model->branch_id === null && ($id = BranchContext::id())) {
                $model->branch_id = $id;
            }
        });
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
