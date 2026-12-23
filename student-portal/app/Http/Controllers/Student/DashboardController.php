<?php
namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Bed;
use App\Models\Complaint;
use App\Models\HousingSeason;
use App\Services\ApplicationFormService;

class DashboardController extends Controller
{
    public function index(ApplicationFormService $form)
    {
        $user = auth()->user();

        return view('student.dashboard', [
            'application' => $form->current($user),
            'season'      => HousingSeason::active(),
            'bed'         => Bed::with('room.beds.student', 'room.apartment.floor.building.supervisor')->where('user_id', $user->id)->first(),
            'complaints'  => Complaint::where('user_id', $user->id)->latest()->take(3)->get(),
        ]);
    }
}
