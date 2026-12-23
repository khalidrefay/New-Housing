<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Building;
use App\Models\Complaint;
use App\Models\Payment;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            // ── الطلبات ──────────────────────────────────────────────
            'total_applications'     => Application::where('status', '!=', 'draft')->count(),
            'submitted_applications' => Application::where('status','submitted')->count(),
            'accepted_applications'  => Application::where('status','accepted')->count(),
            'waitlisted'             => Application::where('status','waitlisted')->count(),

            // ── الدفع ─────────────────────────────────────────────────
            'pending_payments'       => Payment::where('status','receipt_uploaded')->count(),
            'confirmed_payments'     => Payment::where('status','confirmed')->count(),

            // ── المباني ───────────────────────────────────────────────
            'total_buildings'        => Building::count(),
            'male_buildings'         => Building::where('gender','male')->count(),
            'female_buildings'       => Building::where('gender','female')->count(),

            // ── الشكاوى ───────────────────────────────────────────────
            'open_complaints'        => Complaint::where('status','open')->count(),
            'in_progress_complaints' => Complaint::where('status','in_progress')->count(),
        ];

        // آخر 5 طلبات مُرسَلة
        $recentApplications = Application::with('student')
            ->where('status','submitted')
            ->latest()
            ->take(5)
            ->get();

        // الإيصالات اليدوية الجديدة تنتظر التأكيد
        $pendingReceipts = Payment::with('application.student')
            ->where('status','receipt_uploaded')
            ->latest()
            ->take(5)
            ->get();

        // آخر 5 شكاوى مفتوحة
        $openComplaints = Complaint::with(['reporter','building'])
            ->where('status','open')
            ->latest()
            ->take(5)
            ->get();

        // نسب إشغال العمارات
        $buildingsOccupancy = Building::where('is_active', true)
            ->get()
            ->map(fn($b) => [
                'name'     => $b->name,
                'gender'   => $b->gender_arabic,
                'rate'     => $b->occupancyRate(),
                'occupied' => $b->occupiedBeds(),
                'total'    => $b->totalBeds(),
            ]);

        return view('admin.dashboard', compact(
            'stats','recentApplications','pendingReceipts','openComplaints','buildingsOccupancy'
        ));
    }
}
