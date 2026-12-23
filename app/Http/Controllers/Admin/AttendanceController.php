<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Building;
use Illuminate\Http\Request;

/** سجل الحضور يُغلق بعد تسجيل المشرف؛ التصحيح من هنا فقط */
class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['building_id' => 'nullable|integer', 'date' => 'nullable|date|before_or_equal:today']);

        $buildings = Building::orderBy('name')->get();
        $building  = isset($data['building_id']) ? $buildings->firstWhere('id', $data['building_id']) ?? abort(404) : $buildings->first();
        $date      = $data['date'] ?? now()->toDateString();
        $records   = $building
            ? Attendance::with('student', 'recorder')->where('building_id', $building->id)->whereDate('date', $date)->get()
            : collect();

        return view('admin.attendance.index', compact('buildings', 'building', 'date', 'records'));
    }

    public function update(Request $request, Attendance $attendance)
    {
        $attendance->update($request->validate([
            'status' => 'required|in:present,absent,excused',
            'note'   => 'nullable|string|max:200',
        ]));
        return back()->with('success', "تم تصحيح حضور {$attendance->student->name}");
    }
}
