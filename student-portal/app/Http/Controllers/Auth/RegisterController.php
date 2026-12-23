<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use App\Services\EmailVerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** تسجيل الطلاب فقط؛ حسابات الموظفين ينشئها السوبر أدمن */
class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register', [
            'branches' => Branch::where('is_active', true)->orderBy('id')->get(),
            'domains'  => config('housing.student_email_domains'),
        ]);
    }

    public function store(Request $request, EmailVerificationService $verification)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->email))]);
        $domains = config('housing.student_email_domains');

        $data = $request->validate([
            // الاسم الرباعي: أربع كلمات على الأقل
            'name'      => ['required', 'string', 'max:150', 'regex:/^\s*\S+(\s+\S+){3,}\s*$/u'],
            'email'     => ['required', 'email', 'max:255',
                fn ($attr, $value, $fail) => $domains && !in_array(substr(strrchr($value, '@') ?: '@', 1), $domains, true)
                    ? $fail('استخدم بريدك الجامعي المنتهي بـ: ' . implode(' أو ', array_map(fn ($d) => "@{$d}", $domains))) : null,
                Rule::unique('users', 'email')->where(fn ($q) => $q->whereNotNull('email_verified_at'))],
            'phone'     => ['required', 'regex:/^01[0-9]{9}$/'],
            'gender'    => 'required|in:male,female',
            'branch_id' => ['required', Rule::exists('branches', 'id')->where('is_active', true)],
            'password'  => 'required|string|min:8|confirmed',
        ], [
            'name.regex'  => 'اكتب الاسم الرباعي كاملاً',
            'phone.regex' => 'رقم الهاتف يجب أن يتكون من 11 رقماً ويبدأ بـ 01',
            'email.unique'=> 'هذا البريد مسجَّل بالفعل. سجّل الدخول',
        ]);

        $user = DB::transaction(function () use ($data) {
            // حساب سابق لم يُفعَّل بنفس البريد: يُستبدل بالكامل حتى لا يحجز أحد بريد غيره
            User::where('email', $data['email'])->whereNull('email_verified_at')->role('student')->get()->each->delete();
            abort_if(User::where('email', $data['email'])->exists(), 422, 'لا يمكن التسجيل بهذا البريد. تواصل مع إدارة السكن');

            $user = User::create([...$data, 'name' => preg_replace('/\s+/u', ' ', trim($data['name'])), 'is_active' => true]);
            $user->assignRole('student');
            return $user;
        });

        $verification->send($user);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.show');
    }
}
