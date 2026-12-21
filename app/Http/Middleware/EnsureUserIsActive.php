<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * يمنع الدخول لو الحساب معطَّل من الأدمن
 * يتفعّل على كل الـ routes بعد تسجيل الدخول
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && ! Auth::user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'حسابك موقوف. تواصل مع إدارة السكن.']);
        }

        return $next($request);
    }
}
