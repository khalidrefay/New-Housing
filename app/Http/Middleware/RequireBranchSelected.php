<?php
namespace App\Http\Middleware;

use App\Support\BranchContext;
use Closure;
use Illuminate\Http\Request;

/** عمليات القبول/التوزيع تتم داخل فرع واحد فقط؛ السوبر أدمن عليه اختيار الفرع أولاً */
class RequireBranchSelected
{
    public function handle(Request $request, Closure $next)
    {
        if (BranchContext::id() === null) {
            return redirect()->route('admin.dashboard')
                ->with('error', 'اختر الفرع أولاً من القائمة الجانبية قبل تنفيذ عمليات القبول أو التوزيع.');
        }
        return $next($request);
    }
}
