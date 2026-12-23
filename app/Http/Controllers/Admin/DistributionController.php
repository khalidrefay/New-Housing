<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Bed;
use App\Models\User;
use App\Services\DistributionExport;
use App\Services\DistributionService;
use App\Services\XlsxExporter;
use Illuminate\Http\Request;

class DistributionController extends Controller
{
    public function __construct(private DistributionService $service, private DistributionExport $export) {}

    /** 'male' | 'female' | 'both' ⇒ قائمة الأجناس */
    private function genders(?string $g): array
    {
        return match ($g) { 'male' => ['male'], 'female' => ['female'], default => ['male', 'female'] };
    }

    public function index()
    {
        return view('admin.distribution.index', [
            'stats'      => $this->service->stats(),
            'strategies' => DistributionService::STRATEGIES,
            'result'     => null,
        ]);
    }

    public function run(Request $request)
    {
        $data = $request->validate([
            'mode'     => 'required|in:preview,apply',
            'strategy' => 'required|in:' . implode(',', array_keys(DistributionService::STRATEGIES)),
            'gender'   => 'required|in:male,female,both',
        ]);

        $apply  = $data['mode'] === 'apply';
        $result = $this->service->distribute($data['strategy'], $request->boolean('include_unpaid'), $apply, auth()->id(), $this->genders($data['gender']));

        return view('admin.distribution.index', [
            'stats'      => $this->service->stats(),
            'strategies' => DistributionService::STRATEGIES,
            'result'     => $result,
            'applied'    => $apply,
            'input'      => $data + ['include_unpaid' => $request->boolean('include_unpaid')],
        ]);
    }

    // ── تصدير Excel ─────────────────────────────────────────────────
    /** المُسكَّنون حالياً (بعد التنفيذ) — ورقة لكل جنس */
    public function export(Request $request)
    {
        $g = $request->validate(['gender' => 'required|in:male,female,both'])['gender'];
        return XlsxExporter::download('distribution-' . $g . '-' . now()->format('Y-m-d') . '.xlsx',
            $this->export->placements($this->genders($g)));
    }

    /** خطة المعاينة (لم تُحفظ بعد) */
    public function exportPlan(Request $request)
    {
        $data = $request->validate([
            'strategy' => 'required|in:' . implode(',', array_keys(DistributionService::STRATEGIES)),
            'gender'   => 'required|in:male,female,both',
        ]);
        $genders = $this->genders($data['gender']);
        $result  = $this->service->distribute($data['strategy'], $request->boolean('include_unpaid'), false, null, $genders);
        return XlsxExporter::download('distribution-preview-' . $data['gender'] . '-' . now()->format('Y-m-d') . '.xlsx',
            $this->export->plan($result['plan'], $genders));
    }

    // ── التعديل اليدوي ──────────────────────────────────────────────
    public function manual(Request $request)
    {
        $beds = Bed::with(['student', 'room.apartment.floor.building'])
            ->whereNotNull('user_id')
            ->when($request->filled('search'), fn ($q) =>
                $q->whereHas('student', fn ($s) => $s->where('name', 'like', '%' . $request->search . '%')))
            ->orderBy('room_id')->orderBy('bed_number')
            ->paginate(30)->withQueryString();

        $waitlist = Application::with('student')
            ->where('status', 'waitlisted')
            ->orderByDesc('score')->orderBy('submitted_at')
            ->limit(200)->get()
            ->groupBy(fn ($a) => $a->student?->gender);

        $freeBeds = [];
        foreach (['male', 'female'] as $g) {
            $freeBeds[$g] = $this->service->freeBeds($g)
                ->map(fn ($b) => ['id' => $b->id, 'label' => $this->service->bedLabel($b)])->values();
        }

        return view('admin.distribution.manual', [
            'beds'     => $beds,
            'waitlist' => $waitlist,
            'freeBeds' => $freeBeds,
            'service'  => $this->service,
        ]);
    }

    public function move(Request $request, User $student)
    {
        $request->validate(['bed_id' => 'required|integer|exists:beds,id']);
        return $this->attempt(fn () => $this->service->move($student, (int) $request->bed_id), "تم نقل {$student->name}");
    }

    public function remove(User $student)
    {
        return $this->attempt(fn () => $this->service->remove($student, auth()->id()),
            "تمت إزالة {$student->name} من الغرفة وإعادته لقائمة الانتظار");
    }

    public function assign(Request $request, Application $application)
    {
        $request->validate(['bed_id' => 'required|integer|exists:beds,id']);
        return $this->attempt(fn () => $this->service->assignFromWaitlist($application, (int) $request->bed_id, auth()->id()),
            'تم تسكين الطالب من قائمة الانتظار');
    }

    public function swap(Request $request, User $student)
    {
        $request->validate(['application_id' => 'required|integer|exists:applications,id']);
        $waiting = Application::findOrFail($request->application_id);
        return $this->attempt(fn () => $this->service->swap($student, $waiting, auth()->id()), 'تم الاستبدال بنجاح');
    }

    public function promote(Request $request)
    {
        $request->validate(['gender' => 'required|in:male,female']);
        $n = $this->service->promoteFromWaitlist($request->gender);
        return back()->with('success', $n ? "تمت ترقية {$n} طالب من قائمة الانتظار إلى مرحلة الدفع" : 'لا توجد سعة متاحة للترقية حالياً');
    }

    private function attempt(callable $fn, string $okMessage)
    {
        try {
            $fn();
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', $okMessage);
    }
}
