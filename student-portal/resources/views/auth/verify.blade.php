@extends('layouts.guest')
@section('title', 'تفعيل الحساب')
@section('subtitle', 'أرسلنا كوداً من 6 أرقام إلى ' . auth()->user()->email)

@section('content')
<form method="POST" action="{{ route('verification.verify') }}" class="space-y-4">
    @csrf
    <label for="code" class="lbl text-center">كود التفعيل</label>
    <input id="code" name="code" required autofocus inputmode="numeric" maxlength="6" autocomplete="one-time-code" dir="ltr" class="field text-center text-2xl tracking-[0.5em]">
    @error('code')<p class="err text-center">{{ $message }}</p>@enderror
    <button class="w-full bg-slate-800 hover:bg-slate-900 text-white py-2.5 rounded-lg font-semibold">تفعيل</button>
</form>
<div class="flex justify-between mt-5 text-sm">
    <form method="POST" action="{{ route('verification.resend') }}">@csrf<button class="text-blue-600 hover:underline">إرسال كود جديد</button></form>
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="text-gray-500 hover:underline">تسجيل الخروج</button></form>
</div>
@endsection
