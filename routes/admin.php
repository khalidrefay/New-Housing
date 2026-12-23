<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\BuildingController;
use App\Http\Controllers\Admin\ApplicationController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ComplaintController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\AcceptanceCriteriaController;
use App\Http\Controllers\Admin\DistributionController;
use App\Http\Controllers\Admin\BranchSwitchController;
use App\Http\Controllers\Admin\FormFieldController;
use App\Http\Controllers\Admin\WaitlistController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\SeasonController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\AuditController;

Route::prefix('admin')->name('admin.')->middleware(['auth', 'active', 'role:super_admin|housing_admin|finance'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('role:super_admin|housing_admin')->name('dashboard');

    // ── تبديل الفرع (سوبر أدمن) ────────────────────────────────────
    Route::post('/branch', BranchSwitchController::class)->middleware('role:super_admin')->name('branch.switch');

    // ── حقول نموذج التقديم ──────────────────────────────────────────
    Route::get('/form-fields', [FormFieldController::class, 'index'])
        ->middleware('permission:form-fields.view')->name('form-fields.index');
    Route::middleware('permission:form-fields.manage')->prefix('form-fields')->name('form-fields.')->group(function () {
        Route::get('/create', [FormFieldController::class, 'create'])->name('create');
        Route::post('/', [FormFieldController::class, 'store'])->name('store');
        Route::get('/{field}/edit', [FormFieldController::class, 'edit'])->name('edit');
        Route::put('/{field}', [FormFieldController::class, 'update'])->name('update');
        Route::patch('/{field}/toggle', [FormFieldController::class, 'toggle'])->name('toggle');
        Route::post('/reorder', [FormFieldController::class, 'reorder'])->name('reorder');
        Route::patch('/{field}/move', [FormFieldController::class, 'move'])->name('move');
        Route::delete('/{field}', [FormFieldController::class, 'destroy'])->name('destroy');
    });

    // ── التقارير ────────────────────────────────────────────────────
    Route::get('/reports', [ReportController::class, 'index'])
        ->middleware('permission:reports.view-all')->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])
        ->middleware('permission:reports.export')->name('reports.export');

    // ── المباني ─────────────────────────────────────────────────────
    // مسارات الإدارة أولاً حتى لا يلتقط {building} المسار /buildings/create
    Route::resource('buildings', BuildingController::class)
        ->except(['index', 'show'])->middleware('permission:buildings.manage');
    Route::resource('buildings', BuildingController::class)
        ->only(['index', 'show'])->middleware('permission:buildings.view');

    Route::patch('/rooms/{room}/status', [RoomController::class, 'updateStatus'])
        ->middleware('permission:buildings.manage')->name('rooms.update-status');

    // ── مواسم التسكين والرسوم ───────────────────────────────────────
    Route::get('/seasons', [SeasonController::class, 'index'])->middleware('permission:seasons.view')->name('seasons.index');
    Route::resource('seasons', SeasonController::class)->only(['create', 'store', 'edit', 'update', 'destroy'])
        ->middleware('permission:seasons.manage');

    // ── تصحيح الحضور ────────────────────────────────────────────────
    Route::get('/attendance', [AttendanceController::class, 'index'])->middleware('permission:attendance.view-all')->name('attendance.index');
    Route::patch('/attendance/{attendance}', [AttendanceController::class, 'update'])->middleware('permission:attendance.edit')->name('attendance.update');

    // ── الطلبات ─────────────────────────────────────────────────────
    Route::middleware('permission:applications.view')->group(function () {
        Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
        Route::get('/applications/{application}', [ApplicationController::class, 'show'])->name('applications.show');
        Route::get('/applications/{application}/files/{field}', [ApplicationController::class, 'file'])->name('applications.file');
    });
    Route::patch('/applications/{application}/status', [ApplicationController::class, 'updateStatus'])
        ->middleware('permission:applications.review')->name('applications.update-status');
    Route::post('/applications-bulk', [ApplicationController::class, 'bulk'])
        ->middleware('permission:applications.review')->name('applications.bulk');

    // ── قائمة الانتظار والمتأخرون في الدفع ──────────────────────────
    Route::get('/waitlist', [WaitlistController::class, 'index'])
        ->middleware('permission:applications.view')->name('waitlist.index');
    Route::middleware('permission:applications.review')->prefix('waitlist')->name('waitlist.')->group(function () {
        Route::patch('/{application}/move', [WaitlistController::class, 'move'])->name('move');
        Route::post('/{application}/promote', [WaitlistController::class, 'promote'])->name('promote');
        Route::patch('/{application}/extend', [WaitlistController::class, 'extend'])->name('extend');
        Route::post('/fill', [WaitlistController::class, 'fill'])->middleware('branch.required')->name('fill');
        Route::post('/release', [WaitlistController::class, 'release'])->middleware('branch.required')->name('release');
    });

    // ── المدفوعات ───────────────────────────────────────────────────
    Route::get('/payments', [PaymentController::class, 'index'])
        ->middleware('permission:payments.view')->name('payments.index');
    Route::get('/payments/{payment}/receipt', [PaymentController::class, 'receipt'])
        ->middleware('permission:payments.view')->name('payments.receipt');
    Route::patch('/payments/{payment}/confirm', [PaymentController::class, 'confirm'])
        ->middleware('permission:payments.confirm-manual')->name('payments.confirm');
    Route::patch('/payments/{payment}/reject', [PaymentController::class, 'reject'])
        ->middleware('permission:payments.reject-manual')->name('payments.reject');

    // ── معايير القبول ───────────────────────────────────────────────
    Route::get('/acceptance-criteria', [AcceptanceCriteriaController::class, 'index'])
        ->middleware('permission:acceptance-criteria.view')->name('acceptance-criteria.index');
    Route::middleware('permission:acceptance-criteria.manage')->prefix('acceptance-criteria')->name('acceptance-criteria.')->group(function () {
        Route::get('/run', [AcceptanceCriteriaController::class, 'run'])->name('run');
        Route::post('/run', [AcceptanceCriteriaController::class, 'execute'])->middleware('branch.required')->name('run.execute');
        Route::get('/create', [AcceptanceCriteriaController::class, 'create'])->name('create');
        Route::post('/', [AcceptanceCriteriaController::class, 'store'])->name('store');
        Route::get('/{criterion}/edit', [AcceptanceCriteriaController::class, 'edit'])->name('edit');
        Route::put('/{criterion}', [AcceptanceCriteriaController::class, 'update'])->name('update');
        Route::patch('/{criterion}/toggle', [AcceptanceCriteriaController::class, 'toggle'])->name('toggle');
        Route::delete('/{criterion}', [AcceptanceCriteriaController::class, 'destroy'])->name('destroy');
    });

    // ── التوزيع على الغرف ───────────────────────────────────────────
    Route::middleware(['permission:distribution.run', 'branch.required'])->prefix('distribution')->name('distribution.')->group(function () {
        Route::get('/', [DistributionController::class, 'index'])->name('index');
        Route::post('/run', [DistributionController::class, 'run'])->name('run');
    });
    Route::middleware(['permission:distribution.manual-edit', 'branch.required'])->prefix('distribution')->name('distribution.')->group(function () {
        Route::get('/manual', [DistributionController::class, 'manual'])->name('manual');
        Route::post('/promote', [DistributionController::class, 'promote'])->name('promote');
        Route::post('/assign/{application}', [DistributionController::class, 'assign'])->name('assign');
        Route::patch('/move/{student}', [DistributionController::class, 'move'])->name('move');
        Route::patch('/swap/{student}', [DistributionController::class, 'swap'])->name('swap');
        Route::delete('/remove/{student}', [DistributionController::class, 'remove'])->name('remove');
    });

    // ── الشكاوى ─────────────────────────────────────────────────────
    Route::middleware('permission:complaints.view-all')->group(function () {
        Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');
        Route::get('/complaints/{complaint}', [ComplaintController::class, 'show'])->name('complaints.show');
    });
    Route::patch('/complaints/{complaint}/status', [ComplaintController::class, 'updateStatus'])
        ->middleware('permission:complaints.update-status')->name('complaints.update-status');

    // ── المستخدمون (Super Admin فقط) ────────────────────────────────
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/audits', [AuditController::class, 'index'])->name('audits.index');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
    });
});
