<?php
namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Bed;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    /** طلاب عمارات المشرف: الاسم والغرفة والمستوى ورقم التواصل */
    public function index(Request $request)
    {
        $buildings = auth()->user()->supervisedBuildings;
        $ids = $request->filled('building_id') ? $buildings->where('id', (int) $request->building_id)->pluck('id') : $buildings->pluck('id');

        $beds = Bed::with('student.latestApplication', 'room.apartment.floor.building')
            ->whereNotNull('user_id')
            ->whereHas('room.apartment.floor', fn ($q) => $q->whereIn('building_id', $ids))
            ->when($request->filled('search'), fn ($q) => $q->whereHas('student', fn ($s) => $s->where('name', 'like', "%{$request->search}%")))
            ->get()
            ->sortBy(fn ($b) => [$b->room->apartment->floor->building_id, $b->room->apartment->apartment_number, $b->room->room_number, $b->bed_number]);

        return view('supervisor.students.index', compact('buildings', 'beds'));
    }
}
