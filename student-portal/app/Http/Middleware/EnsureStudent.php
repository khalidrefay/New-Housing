<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** يسمح بحسابات الطلاب المفعّلة فقط، ويُخرج أي حساب آخر (موقوف أو موظف) */
class EnsureStudent
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->is_active && $user->isStudent()) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => $user?->isStudent()
            ? 'حسابك موقوف. تواصل مع إدارة السكن.'
            : 'هذه البوابة للطلاب فقط.']);
    }
}
