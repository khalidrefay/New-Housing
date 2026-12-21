<?php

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
    }
    return redirect()->route('login');
});

// Auth routes (Breeze)
require __DIR__.'/auth.php';

// Admin routes
require __DIR__.'/admin.php';

// Supervisor routes
require __DIR__.'/supervisor.php';

// Student routes — excluded for now
// require __DIR__.'/student.php';
