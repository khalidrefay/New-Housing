<?php
namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Bed;
use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ComplaintController extends Controller
{
    public function __construct(private ComplaintService $service) {}

    public function index()
    {
        return view('student.complaints.index', [
            'complaints' => Complaint::where('user_id', auth()->id())->latest()->paginate(15),
            'housed'     => (bool) $this->bed(),
        ]);
    }

    public function create()
    {
        $bed = $this->bed();
        return $bed
            ? view('student.complaints.create', compact('bed'))
            : redirect()->route('student.complaints.index')->with('error', 'الشكاوى متاحة بعد تسكينك في غرفة');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type'     => ['required', Rule::in(array_keys(Complaint::TYPES))],
            'priority' => ['required', Rule::in(array_keys(Complaint::PRIORITIES))],
            'title'    => 'required|string|max:150',
            'body'     => 'required|string|max:5000',
            'images'   => 'nullable|array|max:5',
            'images.*' => 'image|max:2048',
        ]);
        $bed = $this->bed() ?? abort(403, 'الشكاوى متاحة بعد تسكينك في غرفة');

        // الموقع يُملأ تلقائياً من سرير الطالب
        $complaint = $this->service->create(auth()->user(), $data + [
            'building_id' => $bed->room->apartment->floor->building_id, 'room_id' => $bed->room_id,
        ], $request->file('images') ?? []);

        return redirect()->route('student.complaints.show', $complaint)->with('success', 'تم إرسال الشكوى');
    }

    public function show(Complaint $complaint)
    {
        Gate::authorize('view', $complaint);
        return view('student.complaints.show', ['complaint' => $complaint->load('building', 'room.apartment', 'comments.author')]);
    }

    /** بعد الحل: الطالب يؤكد (إغلاق) أو يعيد فتح المشكلة */
    public function feedback(Request $request, Complaint $complaint)
    {
        Gate::authorize('feedback', $complaint);
        $data = $request->validate([
            'resolved' => 'required|boolean',
            'comment'  => 'required_if:resolved,0|nullable|string|max:2000',
        ], ['comment.required_if' => 'اكتب ما الذي لم يُحل بعد']);

        if (filled($data['comment'] ?? null)) {
            $this->service->comment($complaint, auth()->user(), $data['comment']);
        }
        $this->service->changeStatus($complaint, auth()->user(), $request->boolean('resolved') ? 'closed' : 'in_progress');

        return back()->with('success', $request->boolean('resolved') ? 'شكراً لك، تم إغلاق الشكوى' : 'تمت إعادة الشكوى للمعالجة');
    }

    private function bed(): ?Bed
    {
        return Bed::with('room.apartment.floor.building')->where('user_id', auth()->id())->first();
    }
}
