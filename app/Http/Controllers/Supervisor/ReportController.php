<?php
namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Building;
use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function monthly(Request $request)
    {
        $request->validate(['month' => 'nullable|date_format:Y-m']);
        $month     = $request->input('month', now()->format('Y-m'));
        $buildings = auth()->user()->supervisedBuildings;
        $buildingIds = $buildings->pluck('id');

        [$year, $mon] = explode('-', $month);

        // تجميع الحضور حسب الطالب
        $attendance = Attendance::with('student')
            ->whereIn('building_id', $buildingIds)
            ->whereYear('date', $year)
            ->whereMonth('date', $mon)
            ->select('student_id',
                DB::raw("SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) as present"),
                DB::raw("SUM(CASE WHEN status='absent'  THEN 1 ELSE 0 END) as absent"),
                DB::raw("SUM(CASE WHEN status='excused' THEN 1 ELSE 0 END) as excused")
            )
            ->groupBy('student_id')
            ->get();

        $attendanceStats = [
            'days_recorded' => Attendance::whereIn('building_id', $buildingIds)
                ->whereYear('date', $year)->whereMonth('date', $mon)
                ->distinct()->count('date'),
            'total_present' => $attendance->sum('present'),
            'total_absent'  => $attendance->sum('absent'),
            'total_excused' => $attendance->sum('excused'),
        ];

        // إحصائيات الشكاوى
        $complaints = Complaint::whereIn('building_id', $buildingIds)
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $mon)
            ->get();

        $complaintStats = [
            'total'       => $complaints->count(),
            'open'        => $complaints->where('status', 'open')->count(),
            'in_progress' => $complaints->where('status', 'in_progress')->count(),
            'closed'      => $complaints->where('status', 'closed')->count(),
            'by_type'     => $complaints->groupBy('type')->map->count()->toArray(),
        ];

        // أعلى الغيابات
        $topAbsentStudents = $attendance->sortByDesc('absent')->take(5)->values();

        return view('supervisor.reports.monthly', compact(
            'buildings', 'month', 'attendance', 'attendanceStats',
            'complaintStats', 'topAbsentStudents'
        ));
    }

    public function export(Request $request)
    {
        $request->validate(['month' => 'nullable|date_format:Y-m']);
        $month   = $request->input('month', now()->format('Y-m'));
        $buildingId = $request->building_id ?? auth()->user()->supervisedBuildings->first()?->id;

        abort_unless($buildingId, 404);

        $building = Building::findOrFail($buildingId);
        // Check supervisor owns this building
        abort_unless(auth()->user()->supervisedBuildings->contains('id', $buildingId), 403);

        [$year, $mon] = explode('-', $month);

        $rows = Attendance::with('student')
            ->where('building_id', $buildingId)
            ->whereYear('date', $year)
            ->whereMonth('date', $mon)
            ->orderBy('date')
            ->get();

        $filename = "attendance-{$building->name}-{$month}.csv";
        $headers  = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"attendance-{$month}.csv\"; filename*=UTF-8''" . rawurlencode($filename),
        ];

        $callback = function () use ($rows) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM للعربي في Excel
            fputcsv($file, ['اسم الطالب', 'التاريخ', 'الحالة', 'ملاحظة'], ',', '"', '');
            foreach ($rows as $row) {
                fputcsv($file, [
                    $row->student->name ?? '—',
                    $row->date->format('Y-m-d'),
                    $row->status_arabic,
                    $row->note ?? '',
                ], ',', '"', '');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
