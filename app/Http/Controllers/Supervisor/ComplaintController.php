<?php
namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ComplaintController extends Controller
{
    public function index(Request $request)
    {
        $buildingIds = auth()->user()->supervisedBuildings->pluck('id');

        $query = Complaint::with(['reporter','building'])
            ->whereIn('building_id', $buildingIds)
            ->latest();

        if ($request->filled('status')) $query->where('status', $request->status);
        if ($request->filled('building_id')) $query->where('building_id', $request->building_id);
        if ($request->filled('type'))   $query->where('type',   $request->type);

        $complaints = $query->paginate(15)->withQueryString();

        return view('supervisor.complaints.index', compact('complaints'));
    }

    public function show(Complaint $complaint)
    {
        $this->authorizeComplaint($complaint);
        $complaint->load('reporter','building','room.apartment','comments.author');
        return view('supervisor.complaints.show', compact('complaint'));
    }

    public function create()
    {
        $buildings = auth()->user()->supervisedBuildings;
        return view('supervisor.complaints.create', compact('buildings'));
    }

    public function store(Request $request, ComplaintService $service)
    {
        $data = $request->validate([
            'building_id' => 'required|exists:buildings,id',
            'type'        => 'required|in:electrical,plumbing,cleaning,security,other',
            'priority'    => ['nullable', Rule::in(array_keys(Complaint::PRIORITIES))],
            'title'       => 'required|string|max:150',
            'body'        => 'required|string',
            'images'      => 'nullable|array|max:5',
            'images.*'    => 'nullable|image|max:2048',
        ]);

        $this->authorizeBuilding(Building::findOrFail($data['building_id']));

        $service->create(auth()->user(), $data, $request->file('images') ?? []);

        return redirect()->route('supervisor.complaints.index')
            ->with('success', 'تم تسجيل الشكوى');
    }

    public function updateStatus(Request $request, Complaint $complaint, ComplaintService $service)
    {
        $this->authorizeComplaint($complaint);

        abort_if($complaint->isFinished(), 403, 'الشكوى مُغلقة');

        // إغلاق شكوى الطالب يكون بتأكيده هو (أو الأدمن)؛ المشرف يغلق ما سجّله بنفسه فقط
        $allowed = $complaint->user_id === auth()->id() ? 'in_progress,pending_feedback,closed' : 'in_progress,pending_feedback';
        $data = $request->validate([
            'status'     => "required|in:{$allowed}",
            'admin_note' => 'nullable|string|max:1000',
        ]);

        $service->changeStatus($complaint, auth()->user(), $data['status'], [
            'admin_note' => $data['admin_note'] ?? $complaint->admin_note,
        ]);

        return back()->with('success', 'تم تحديث حالة الشكوى');
    }

    private function authorizeComplaint(Complaint $complaint): void
    {
        $ids = auth()->user()->supervisedBuildings->pluck('id');
        if (!$ids->contains($complaint->building_id)) {
            abort(403);
        }
    }

    private function authorizeBuilding(Building $building): void
    {
        if ($building->supervisor_id !== auth()->id()) abort(403);
    }
}
