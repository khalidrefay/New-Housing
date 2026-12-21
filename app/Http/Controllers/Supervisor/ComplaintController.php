<?php
namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Complaint;
use Illuminate\Http\Request;

class ComplaintController extends Controller
{
    public function index(Request $request)
    {
        $buildingIds = auth()->user()->supervisedBuildings->pluck('id');

        $query = Complaint::with(['reporter','building'])
            ->whereIn('building_id', $buildingIds)
            ->latest();

        if ($request->filled('status')) $query->where('status', $request->status);
        if ($request->filled('type'))   $query->where('type',   $request->type);

        $complaints = $query->paginate(15)->withQueryString();

        return view('supervisor.complaints.index', compact('complaints'));
    }

    public function show(Complaint $complaint)
    {
        $this->authorizeComplaint($complaint);
        $complaint->load('reporter','building','room');
        return view('supervisor.complaints.show', compact('complaint'));
    }

    public function create()
    {
        $buildings = auth()->user()->supervisedBuildings;
        return view('supervisor.complaints.create', compact('buildings'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'building_id' => 'required|exists:buildings,id',
            'type'        => 'required|in:electrical,plumbing,cleaning,security,other',
            'title'       => 'required|string|max:150',
            'body'        => 'required|string',
            'images'      => 'nullable|array|max:5',
            'images.*'    => 'nullable|image|max:2048',
        ]);

        $this->authorizeBuilding(Building::findOrFail($data['building_id']));

        $imagePaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $imagePaths[] = $image->store('complaints', 'public');
            }
        }
        $data['images'] = $imagePaths;

        Complaint::create([
            ...$data,
            'user_id' => auth()->id(),
            'status'  => 'open',
        ]);

        return redirect()->route('supervisor.complaints.index')
            ->with('success', 'تم تسجيل الشكوى');
    }

    public function updateStatus(Request $request, Complaint $complaint)
    {
        $this->authorizeComplaint($complaint);

        $data = $request->validate([
            'status'     => 'required|in:in_progress,pending_feedback,closed',
            'admin_note' => 'nullable|string',
        ]);

        $complaint->update([
            'status'     => $data['status'],
            'admin_note' => $data['admin_note'] ?? $complaint->admin_note,
            'closed_at'  => $data['status'] === 'closed' ? now() : null,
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
