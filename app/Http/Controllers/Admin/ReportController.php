<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Building;
use App\Models\Complaint;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** تقارير الإدارة: الإشغال + الحضور + الشكاوى، مفلترة تلقائياً بفرع المستخدم */
class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$month, $from, $to, $buildingId] = $this->filters($request);

        $buildings = Building::with('branch')->orderBy('gender')->orderBy('name')->get();
        $selected  = $buildingId ? $buildings->where('id', $buildingId) : $buildings;

        // ── الإشغال ──
        $occupancy = $selected->map(fn ($b) => [
            'building' => $b, 'total' => $b->totalBeds(), 'occupied' => $b->occupiedBeds(), 'rate' => $b->occupancyRate(),
        ]);

        // ── الحضور (يتطلب attendance.view-all) ──
        $attendanceRows = collect();
        $topAbsent      = collect();
        if (auth()->user()->can('attendance.view-all')) {
            $base = Attendance::whereBetween('date', [$from, $to])
                ->when($buildingId, fn ($q) => $q->where('building_id', $buildingId));

            $attendanceRows = (clone $base)
                ->select('building_id',
                    DB::raw("SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) as present"),
                    DB::raw("SUM(CASE WHEN status='absent'  THEN 1 ELSE 0 END) as absent"),
                    DB::raw("SUM(CASE WHEN status='excused' THEN 1 ELSE 0 END) as excused"))
                ->groupBy('building_id')->get()->keyBy('building_id');

            $topAbsent = (clone $base)->with('student')
                ->select('student_id', DB::raw("COUNT(*) as absences"))
                ->where('status', 'absent')->groupBy('student_id')
                ->orderByDesc('absences')->limit(10)->get();
        }

        // ── الشكاوى ──
        $complaints = Complaint::whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($buildingId, fn ($q) => $q->where('building_id', $buildingId))->get();

        $complaintStats = [
            'total'       => $complaints->count(),
            'open'        => $complaints->where('status', 'open')->count(),
            'in_progress' => $complaints->where('status', 'in_progress')->count(),
            'closed'      => $complaints->where('status', 'closed')->count(),
            'by_type'     => $complaints->groupBy('type')->map->count(),
        ];

        return view('admin.reports.index', compact(
            'month', 'buildings', 'buildingId', 'occupancy', 'attendanceRows', 'topAbsent', 'complaintStats'
        ));
    }

    public function export(Request $request)
    {
        abort_unless(auth()->user()->can('attendance.view-all'), 403);
        [$month, $from, $to, $buildingId] = $this->filters($request);

        $rows = Attendance::with(['student', 'building.branch'])
            ->whereBetween('date', [$from, $to])
            ->when($buildingId, fn ($q) => $q->where('building_id', $buildingId))
            ->orderBy('building_id')->orderBy('date')->get();

        $filename = "attendance-{$month}.csv";
        $headers  = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->stream(function () use ($rows) {
            $f = fopen('php://output', 'w');
            fprintf($f, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM ليفتح العربي صحيحاً في Excel
            fputcsv($f, ['الفرع', 'العمارة', 'اسم الطالب', 'التاريخ', 'الحالة', 'ملاحظة'], ',', '"', '');
            foreach ($rows as $r) {
                fputcsv($f, [
                    $r->building?->branch?->name ?? '—', $r->building?->name ?? '—', $r->student?->name ?? '—',
                    $r->date->format('Y-m-d'), $r->status_arabic, $r->note ?? '',
                ], ',', '"', '');
            }
            fclose($f);
        }, 200, $headers);
    }

    private function filters(Request $request): array
    {
        $request->validate(['month' => 'nullable|date_format:Y-m', 'building_id' => 'nullable|integer']);
        $month = $request->input('month', now()->format('Y-m'));
        $from  = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $to    = $from->copy()->endOfMonth();

        // العمارة تُتحقق عبر Building (المفلتر بالفرع) فلا يمكن طلب عمارة فرع آخر
        $buildingId = $request->filled('building_id') ? Building::findOrFail($request->building_id)->id : null;

        return [$month, $from, $to, $buildingId];
    }
}
