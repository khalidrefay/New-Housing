<?php
namespace App\Models\Scopes;

use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/** يفلتر الجدول مباشرة على عمود branch_id (والمعايير العامة branch_id = null اختيارياً) */
class BranchScope implements Scope
{
    public function __construct(private bool $includeGlobal = false) {}

    public function apply(Builder $builder, Model $model): void
    {
        $id = BranchContext::id();
        if ($id === null) {
            return;
        }
        $col = $model->qualifyColumn('branch_id');
        $this->includeGlobal
            ? $builder->where(fn ($q) => $q->where($col, $id)->orWhereNull($col))
            : $builder->where($col, $id);
    }
}
