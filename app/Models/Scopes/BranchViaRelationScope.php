<?php
namespace App\Models\Scopes;

use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/** للجداول التي لا تحمل branch_id: تُفلتر عبر علاقة (الطلب / العمارة) وهي نفسها مُفلترة بالفرع */
class BranchViaRelationScope implements Scope
{
    public function __construct(private string $relation) {}

    public function apply(Builder $builder, Model $model): void
    {
        if (BranchContext::id() !== null) {
            $builder->whereHas($this->relation);
        }
    }
}
