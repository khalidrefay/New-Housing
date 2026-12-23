@extends('layouts.guest')
@section('title', 'إنشاء حساب طالب')
@section('subtitle', 'سجّل ببريدك الجامعي للتقديم على السكن')

@section('content')
<form method="POST" action="{{ route('register') }}" class="space-y-4">
    @csrf
    <div>
        <label for="name" class="lbl">الاسم الرباعي</label>
        <input id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" class="field">
        @error('name')<p class="err">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="email" class="lbl">البريد الجامعي</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required dir="ltr" autocomplete="email" class="field text-left" placeholder="{{ $domains ? 'name@' . $domains[0] : '' }}">
        @error('email')<p class="err">{{ $message }}</p>@enderror
    </div>
    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label for="phone" class="lbl">رقم الهاتف</label>
            <input id="phone" name="phone" value="{{ old('phone') }}" required maxlength="11" inputmode="numeric" dir="ltr" class="field text-left">
            @error('phone')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="gender" class="lbl">الجنس</label>
            <select id="gender" name="gender" required class="field"><option value="">اختر...</option>
                <option value="male" @selected(old('gender') === 'male')>ذكر</option><option value="female" @selected(old('gender') === 'female')>أنثى</option>
            </select>
            @error('gender')<p class="err">{{ $message }}</p>@enderror
        </div>
    </div>
    <div>
        <label for="branch_id" class="lbl">الفرع</label>
        <select id="branch_id" name="branch_id" required class="field"><option value="">اختر...</option>
            @foreach($branches as $b)<option value="{{ $b->id }}" @selected(old('branch_id') == $b->id)>{{ $b->name }}</option>@endforeach
        </select>
        @error('branch_id')<p class="err">{{ $message }}</p>@enderror
    </div>
    <div class="grid sm:grid-cols-2 gap-4">
        <div><label for="password" class="lbl">كلمة المرور</label><input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" dir="ltr" class="field text-left"></div>
        <div><label for="password_confirmation" class="lbl">تأكيد كلمة المرور</label><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" dir="ltr" class="field text-left"></div>
    </div>
    @error('password')<p class="err">{{ $message }}</p>@enderror
    <button class="w-full bg-slate-800 hover:bg-slate-900 text-white py-2.5 rounded-lg font-semibold">إنشاء الحساب</button>
    <p class="text-center text-sm text-gray-500">لديك حساب؟ <a href="{{ route('login') }}" class="text-blue-600 hover:underline">سجّل الدخول</a></p>
</form>
@endsection
