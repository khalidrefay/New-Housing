<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Support\BranchContext;
use Illuminate\Http\Request;

class BranchSwitchController extends Controller
{
    /** السوبر أدمن فقط: اختيار الفرع المعروض (أو كل الفروع) */
    public function __invoke(Request $request)
    {
        $data = $request->validate(['branch_id' => 'nullable|exists:branches,id']);
        BranchContext::set($data['branch_id'] ? (int) $data['branch_id'] : null);
        return redirect()->route('admin.dashboard');
    }
}
