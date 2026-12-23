<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Complaint;
use App\Models\User;
use App\Services\ComplaintService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ComplaintController extends Controller
{
    public function index(Request $request)
    {
        $query = Complaint::with(['reporter','building','assignee'])->latest();

        if ($request->filled('status'))      $query->where('status', $request->status);
        if ($request->filled('type'))        $query->where('type', $request->type);
        if ($request->filled('priority'))    $query->where('priority', $request->priority);
        if ($request->filled('building_id')) $query->where('building_id', $request->building_id);

        $complaints = $query->paginate(20)->withQueryString();
        $buildings  = Building::orderBy('name')->get();

        return view('admin.complaints.index', compact('complaints', 'buildings'));
    }

    public function show(Complaint $complaint)
    {
        $complaint->load('reporter','building','room.apartment','assignee','comments.author');
        $supervisors = User::role('supervisor')->forBranch($complaint->building->branch_id)->get();
        return view('admin.complaints.show', compact('complaint', 'supervisors'));
    }

    public function updateStatus(Request $request, Complaint $complaint, ComplaintService $service)
    {
        $data = $request->validate([
            'status'      => 'required|in:open,in_progress,pending_feedback,closed,rejected',
            'priority'    => ['nullable', Rule::in(array_keys(Complaint::PRIORITIES))],
            // الرفض لا بد أن يوضّح السبب للطالب
            'admin_note'  => 'required_if:status,rejected|nullable|string|max:1000',
            'assigned_to' => ['nullable', Rule::in(User::role('supervisor')->forBranch($complaint->building->branch_id)->pluck('id'))],
        ], ['admin_note.required_if' => 'اكتب سبب الرفض في ملاحظة الإدارة']);

        $service->changeStatus($complaint, auth()->user(), $data['status'], [
            'priority'    => $data['priority'] ?? $complaint->priority,
            'admin_note'  => $data['admin_note'] ?? $complaint->admin_note,
            'assigned_to' => $data['assigned_to'] ?? $complaint->assigned_to,
        ]);

        return back()->with('success', 'تم تحديث حالة الشكوى');
    }
}
