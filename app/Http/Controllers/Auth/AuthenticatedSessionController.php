<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $user = Auth::user();
        $user->update(['last_login_at' => now()]);

        return redirect()->intended($this->redirectBasedOnRole($user));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

    private function redirectBasedOnRole($user): string
    {
        return match (true) {
            $user->hasRole('super_admin')   => route('admin.dashboard'),
            $user->hasRole('housing_admin') => route('admin.dashboard'),
            $user->hasRole('finance')       => route('admin.payments.index'),
            $user->hasRole('supervisor')    => route('supervisor.dashboard'),
            default                         => '/',
        };
    }
}
