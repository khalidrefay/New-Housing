<?php

use App\Http\Controllers\ComplaintCommentController;
use App\Http\Controllers\ComplaintImageController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

// Redirect root to login
Route::get('/', function () {
    if (auth()->check()) {
        $user = auth()->user();
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        if ($user->isFinance()) {
            return redirect()->route('admin.payments.index');
        }
        if ($user->isSupervisor()) {
            return redirect()->route('supervisor.dashboard');
        }
        abort(403, 'حسابك بلا دور. تواصل مع إدارة السكن');
    }
    return redirect()->route('login');
});

// Auth routes (Breeze)
require __DIR__.'/auth.php';

// Admin routes
require __DIR__.'/admin.php';

// Supervisor routes
require __DIR__.'/supervisor.php';

// مشتركة بين كل الأدوار
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/complaints/{complaint}/comments', [ComplaintCommentController::class, 'store'])->name('complaints.comments.store');
    Route::get('/complaints/{complaint}/images/{index}', ComplaintImageController::class)->whereNumber('index')->name('complaints.image');
});

