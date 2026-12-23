<?php
namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Complaint;
use App\Services\ReportExporter;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function monthly(Request $request, ReportService $reports)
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

        $report = $reports->supervisorMonthly($buildings, $month);

        return view('supervisor.reports.monthly', compact(
            'report',
            'buildings', 'month', 'attendance', 'attendanceStats',
            'complaintStats', 'topAbsentStudents'
        ));
    }

    public function export(Request $request, ReportService $reports, ReportExporter $exporter)
    {
        $data = $request->validate([
            'month' => 'nullable|date_format:Y-m', 'format' => 'required|in:xlsx,pdf', 'building_id' => 'nullable|integer',
        ]);
        $buildings = auth()->user()->supervisedBuildings;
        if (isset($data['building_id'])) {
            $buildings = $buildings->where('id', $data['building_id']);
            abort_if($buildings->isEmpty(), 403);
        }
        $month = $data['month'] ?? now()->format('Y-m');

        return $exporter->download($reports->supervisorMonthly($buildings, $month), $data['format'], "monthly-{$month}");
    }
}
