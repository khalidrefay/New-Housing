@extends('layouts.student')
@section('title', 'الدفع')
@section('page-title', 'رسوم السكن')

@section('content')
<div class="card flex flex-wrap items-center justify-between gap-4">
    <div>
        <p class="text-sm text-gray-500">المبلغ المطلوب</p>
        <p class="text-3xl font-bold text-gray-800">{{ number_format($amount, fmod($amount, 1) ? 2 : 0) }} <span class="text-base font-medium">ج.م</span></p>
    </div>
    @if($application->status === 'pending_payment' && $application->payment_due_at)
    <p class="text-sm {{ $application->payment_due_at->isPast() ? 'text-red-700' : 'text-gray-600' }}">آخر موعد: <strong>{{ $application->payment_due_at->format('Y-m-d H:i') }}</strong></p>
    @endif
</div>

@if($blocked)
<div class="bg-blue-50 border border-blue-200 rounded-xl p-4 text-blue-900 text-sm">{{ $application->status === 'pending_payment' ? $blocked : 'حالة طلبك الآن: ' . $application->status_arabic . '. ' . (in_array($application->status, ['payment_confirmed', 'accepted']) ? 'تم سداد الرسوم.' : 'الدفع يُتاح بعد قبولك وتوفر مكان لك.') }}</div>
@else
<div class="grid {{ $online ? 'sm:grid-cols-2' : '' }} gap-6">
    @if($online)
    <div class="card flex flex-col">
        <h2 class="font-semibold text-gray-700 mb-2">الدفع بالبطاقة</h2>
        <p class="text-sm text-gray-500 mb-5 flex-1">ستنتقل إلى صفحة Paymob الآمنة، ويتأكد الدفع تلقائياً.</p>
        <form method="POST" action="{{ route('student.payment.online') }}">@csrf<button class="btn w-full">ادفع الآن</button></form>
    </div>
    @endif
    <div class="card">
        <h2 class="font-semibold text-gray-700 mb-2">رفع إيصال دفع</h2>
        <p class="text-sm text-gray-500 mb-4">ادفع في البنك أو خزينة الجامعة، ثم ارفع صورة الإيصال ليراجعها المسؤول.</p>
        <form method="POST" action="{{ route('student.payment.receipt') }}" enctype="multipart/form-data" class="space-y-3">@csrf
            <input type="file" name="receipt" required accept=".pdf,.jpg,.jpeg,.png" class="field" aria-label="ملف الإيصال">
            <p class="text-xs text-gray-400">PDF أو صورة، حتى 5 ميجابايت</p>
            @error('receipt')<p class="text-red-600 text-xs">{{ $message }}</p>@enderror
            <button class="{{ $online ? 'btn-light' : 'btn' }} w-full">رفع الإيصال</button>
        </form>
    </div>
</div>
@endif

@if($application->payments->isNotEmpty())
<div class="card">
    <h2 class="font-semibold text-gray-700 mb-3">سجل المدفوعات</h2>
    @foreach($application->payments as $p)
    <div class="py-3 border-t border-gray-100 text-sm flex flex-wrap justify-between gap-2">
        <div>
            <p class="font-medium">{{ $p->method_arabic }} — {{ number_format($p->amount) }} ج.م</p>
            <p class="text-xs text-gray-400">{{ $p->created_at->format('Y-m-d H:i') }}{{ $p->transaction_id ? ' · مرجع ' . $p->transaction_id : '' }}</p>
            @if($p->rejection_reason)<p class="text-xs text-red-700 mt-1">السبب: {{ $p->rejection_reason }}</p>@endif
        </div>
        <x-status class="self-start" :color="match($p->status) { 'confirmed' => 'green', 'rejected', 'failed' => 'red', default => 'yellow' }">{{ $p->status_arabic }}</x-status>
    </div>
    @endforeach
</div>
@endif
@endsection
