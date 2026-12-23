<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** بوابة الطالب لا تُفتح قبل تفعيل البريد الجامعي بالكود */
class EnsureStudentVerified
{
    public function handle(Request $request, Closure $next)
    {
        return $request->user()?->email_verified_at ? $next($request) : redirect()->route('verification.show');
    }
}
