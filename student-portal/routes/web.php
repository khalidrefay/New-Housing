<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\ComplaintCommentController;
use App\Http\Controllers\ComplaintImageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymobWebhookController;
use App\Http\Controllers\Student\ApplicationController;
use App\Http\Controllers\Student\ComplaintController;
use App\Http\Controllers\Student\DashboardController;
use App\Http\Controllers\Student\PaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'student.dashboard' : 'login'));

// ── الدخول والتسجيل ─────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1');
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:10,1');
});
Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'student'])->group(function () {
    Route::get('verify-email', [VerifyEmailController::class, 'show'])->name('verification.show');
    Route::post('verify-email', [VerifyEmailController::class, 'verify'])->middleware('throttle:10,1')->name('verification.verify');
    Route::post('verify-email/resend', [VerifyEmailController::class, 'resend'])->middleware('throttle:3,5')->name('verification.resend');
});

// ── بوابة الطالب ────────────────────────────────────────────────────
Route::middleware(['auth', 'student', 'student.verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('student.dashboard');

    Route::get('/application', [ApplicationController::class, 'edit'])->name('student.application.edit');
    Route::post('/application', [ApplicationController::class, 'save'])->name('student.application.save');

    Route::prefix('payment')->name('student.payment.')->group(function () {
        Route::get('/', [PaymentController::class, 'show'])->name('show');
        Route::post('/online', [PaymentController::class, 'online'])->middleware('throttle:10,1')->name('online');
        Route::post('/receipt', [PaymentController::class, 'receipt'])->middleware('throttle:10,1')->name('receipt');
        Route::get('/return', [PaymentController::class, 'return'])->name('return');
    });

    Route::prefix('complaints')->name('student.complaints.')->group(function () {
        Route::get('/', [ComplaintController::class, 'index'])->name('index');
        Route::get('/create', [ComplaintController::class, 'create'])->name('create');
        Route::post('/', [ComplaintController::class, 'store'])->middleware('throttle:10,1')->name('store');
        Route::get('/{complaint}', [ComplaintController::class, 'show'])->name('show');
        Route::post('/{complaint}/feedback', [ComplaintController::class, 'feedback'])->name('feedback');
        Route::get('/{complaint}/images/{index}', ComplaintImageController::class)->whereNumber('index')->name('image');
        Route::post('/{complaint}/comments', [ComplaintCommentController::class, 'store'])->name('comments.store');
    });

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
});

// إشعارات بوابة الدفع (بلا جلسة: موثّقة بتوقيع HMAC)
Route::post('/webhooks/paymob', PaymobWebhookController::class)->name('webhooks.paymob');
