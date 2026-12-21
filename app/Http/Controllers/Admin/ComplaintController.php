<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Http\Request;

class ComplaintController extends Controller
{
    public function index(Request $request)
    {
        $query = Complaint::with(['reporter','building','assignee'])->latest();

        if ($request->filled('status'))      $query->where('status', $request->status);
        if ($request->filled('type'))        $query->where('type', $request->type);
        if ($request->filled('building_id')) $query->where('building_id', $request->building_id);

        $complaints = $query->paginate(20)->withQueryString();
        $buildings  = Building::orderBy('name')->get();

        return view('admin.complaints.index', compact('complaints', 'buildings'));
    }

    public function show(Complaint $complaint)
    {
        $complaint->load('reporter','building','room','assignee');
        $supervisors = User::role('supervisor')->forBranch($complaint->building->branch_id)->get();
        return view('admin.complaints.show', compact('complaint', 'supervisors'));
    }

    public function updateStatus(Request $request, Complaint $complaint)
    {
        $data = $request->validate([
            'status'      => 'required|in:open,in_progress,pending_feedback,closed,rejected',
            'admin_note'  => 'nullable|string|max:1000',
            'assigned_to' => 'nullable|exists:users,id',
        ]);

        $complaint->update([
            'status'      => $data['status'],
            'admin_note'  => $data['admin_note'] ?? $complaint->admin_note,
            'assigned_to' => $data['assigned_to'] ?? $complaint->assigned_to,
            'closed_at'   => in_array($data['status'], ['closed', 'rejected'], true) ? now() : null,
        ]);

        return back()->with('success', 'تم تحديث حالة الشكوى');
    }
}
