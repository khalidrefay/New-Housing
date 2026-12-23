<?php
namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Bed;
use App\Models\Building;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    /**
     * عرض سجل الحضور أو نموذج التسجيل
     */
    public function index(Request $request)
    {
        $request->validate(['date' => 'nullable|date|before_or_equal:today']);

        $buildings  = auth()->user()->supervisedBuildings;
        if ($buildings->isEmpty()) {
            return redirect()->route('supervisor.dashboard')->with('error', 'لم تُسنَد إليك أي عمارة بعد');
        }
        $buildingId = $request->building_id ?? $buildings->first()->id;
        $date       = $request->date ?? now()->toDateString();

        $building = Building::findOrFail($buildingId);
        $this->authorizeBuilding($building);

        // هل تم التسجيل بالفعل لهذا اليوم؟
        $recorded = Attendance::where('building_id', $buildingId)
            ->whereDate('date', $date)
            ->exists();

        if ($recorded) {
            // عرض السجل المحفوظ
            $attendances = Attendance::with('student')
                ->where('building_id', $buildingId)
                ->whereDate('date', $date)
                ->get()
                ->groupBy('status');

            return view('supervisor.attendance.view', compact(
                'buildings','building','date','attendances','recorded'
            ));
        }

        // جلب الطلاب المُسكَنين في العمارة مرتّبين حسب الغرفة
        $students = Bed::with('student','room.apartment.floor')
            ->whereNotNull('user_id')
            ->whereHas('room.apartment.floor', fn($q) => $q->where('building_id', $buildingId))
            ->get()
            ->sortBy('room.apartment.apartment_number');

        return view('supervisor.attendance.record', compact(
            'buildings','building','date','students','recorded'
        ));
    }

    /**
     * حفظ سجل الحضور اليومي
     */
    public function record(Request $request)
    {
        $data = $request->validate([
            'building_id' => 'required|exists:buildings,id',
            'date'        => 'required|date|before_or_equal:today',
            'attendance'  => 'required|array',
            'attendance.*.status' => 'required|in:present,absent,excused',
            'attendance.*.note'   => 'nullable|string|max:200',
        ]);

        $building = Building::findOrFail($data['building_id']);
        $this->authorizeBuilding($building);

        // لا نسمح بالتسجيل مرتين لنفس اليوم
        if (Attendance::where('building_id', $data['building_id'])
                ->whereDate('date', $data['date'])->exists()) {
            return back()->withErrors(['error' => 'تم تسجيل الحضور لهذا اليوم مسبقاً']);
        }

        // لا يُقبل إلا طلاب مُسكَّنون فعلاً في هذه العمارة
        $allowed = Bed::whereNotNull('user_id')
            ->whereHas('room.apartment.floor', fn ($q) => $q->where('building_id', $data['building_id']))
            ->pluck('user_id')
            // من نُقل من عمارة أخرى وسُجّل فيها اليوم لا يُسجَّل مرتين
            ->diff(Attendance::withoutGlobalScopes()->whereDate('date', $data['date'])->pluck('student_id'))->all();
        $data['attendance'] = array_intersect_key($data['attendance'], array_flip($allowed));

        if (empty($data['attendance'])) {
            return back()->withErrors(['error' => 'لا يوجد طلاب صالحون للتسجيل في هذه العمارة']);
        }

        DB::transaction(function () use ($data) {
            foreach ($data['attendance'] as $studentId => $att) {
                Attendance::create([
                    'student_id'  => $studentId,
                    'building_id' => $data['building_id'],
                    'date'        => $data['date'],
                    'status'      => $att['status'],
                    'note'        => $att['note'] ?? null,
                    'recorded_by' => auth()->id(),
                ]);
            }
        });

        return redirect()->route('supervisor.attendance.index', [
            'building_id' => $data['building_id'],
            'date'        => $data['date'],
        ])->with('success', 'تم حفظ سجل الحضور بنجاح ✅');
    }

    /**
     * التقرير الشهري للحضور
     */
    public function monthly(Request $request)
    {
        $request->validate(['month' => 'nullable|date_format:Y-m']);
        $month = $request->input('month', now()->format('Y-m'));
        [$year, $mon] = explode('-', $month);

        $buildings = auth()->user()->supervisedBuildings;
        if ($buildings->isEmpty()) {
            return redirect()->route('supervisor.dashboard')->with('error', 'لم تُسنَد إليك أي عمارة بعد');
        }

        // العمارات المعروضة: المختارة (إن كانت تحت إشرافه) أو كلها
        $buildingIds = $request->filled('building_id')
            ? $buildings->where('id', (int) $request->building_id)->pluck('id')
            : $buildings->pluck('id');

        $records = Attendance::with('student')
            ->whereIn('building_id', $buildingIds)
            ->whereYear('date', $year)
            ->whereMonth('date', $mon)
            ->get();

        $attendance = $records->groupBy('student_id')->map(fn ($rows) => (object) [
            'student' => $rows->first()->student,
            'present' => $rows->where('status', 'present')->count(),
            'absent'  => $rows->where('status', 'absent')->count(),
            'excused' => $rows->where('status', 'excused')->count(),
        ])->sortByDesc('absent')->values();

        $totalPresent = $attendance->sum('present');
        $totalAbsent  = $attendance->sum('absent');
        $totalExcused = $attendance->sum('excused');

        return view('supervisor.attendance.monthly', compact(
            'buildings', 'month', 'attendance', 'totalPresent', 'totalAbsent', 'totalExcused'
        ));
    }

    private function authorizeBuilding(Building $building): void
    {
        if ($building->supervisor_id !== auth()->id()) {
            abort(403, 'هذه العمارة ليست تحت إشرافك');
        }
    }
}
