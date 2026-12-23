<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** دخول الطلاب فقط. حسابات الموظفين تدخل من تطبيق الإدارة */
class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $user = Auth::user();

        if (!$user->isStudent() || !$user->is_active) {
            Auth::guard('web')->logout();
            throw ValidationException::withMessages(['email' => $user->isStudent()
                ? 'حسابك موقوف. تواصل مع إدارة السكن.'
                : 'هذه البوابة للطلاب فقط. حسابات الموظفين تدخل من لوحة الإدارة.']);
        }

        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);

        return redirect()->intended(route('student.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
