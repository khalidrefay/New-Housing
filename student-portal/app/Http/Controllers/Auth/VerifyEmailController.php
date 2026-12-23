<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\EmailVerificationService;
use Illuminate\Http\Request;

class VerifyEmailController extends Controller
{
    public function __construct(private EmailVerificationService $verification) {}

    public function show(Request $request)
    {
        return $request->user()->email_verified_at ? redirect('/') : view('auth.verify');
    }

    public function verify(Request $request)
    {
        $code = $request->validate(['code' => 'required|digits:6'])['code'];
        if (!$this->verification->verify($request->user(), $code)) {
            return back()->withErrors(['code' => 'الكود غير صحيح أو انتهت صلاحيته']);
        }
        return redirect()->route('student.dashboard')->with('success', 'تم تفعيل حسابك');
    }

    public function resend(Request $request)
    {
        if (!$request->user()->email_verified_at) {
            $this->verification->send($request->user());
        }
        return back()->with('success', 'تم إرسال كود جديد إلى بريدك');
    }
}
