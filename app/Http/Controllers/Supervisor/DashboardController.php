<?php
namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Complaint;

class DashboardController extends Controller
{
    public function index()
    {
        $user      = auth()->user();
        $buildings = $user->supervisedBuildings()->get();
        $buildingIds = $buildings->pluck('id');

        $studentsCount  = $buildings->sum(fn ($b) => $b->students()->count());
        $todayRecorded  = Attendance::whereIn('building_id', $buildingIds)
                            ->whereDate('date', today())->exists();
        $absentToday    = Attendance::whereIn('building_id', $buildingIds)
                            ->whereDate('date', today())
                            ->where('status', 'absent')->count();
        $openComplaints = Complaint::whereIn('building_id', $buildingIds)
                            ->where('status', 'open')->count();

        $stats = [
            'buildings_count' => $buildings->count(),
            'students_count'  => $studentsCount,
            'today_recorded'  => $todayRecorded,
            'absent_today'    => $absentToday,
            'open_complaints' => $openComplaints,
        ];

        $recentComplaints = Complaint::with('reporter','building')
            ->whereIn('building_id', $buildingIds)
            ->where('status', 'open')
            ->latest()
            ->take(5)
            ->get();

        $todayAbsences = Attendance::with('student')
            ->whereIn('building_id', $buildingIds)
            ->whereDate('date', today())
            ->where('status', 'absent')
            ->get();

        return view('supervisor.dashboard', compact(
            'stats', 'buildings', 'recentComplaints', 'todayAbsences'
        ));
    }
}
