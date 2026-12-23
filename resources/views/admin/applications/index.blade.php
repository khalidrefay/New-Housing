@extends('layouts.admin')
@section('title', 'الطلبات')
@section('page-title', 'إدارة الطلبات')

@section('content')
@php
    $statusLabels = ['submitted'=>'مقدّمة','pending_payment'=>'انتظار الدفع','payment_confirmed'=>'تم الدفع','accepted'=>'مقبولة (مُسكَّنة)','rejected'=>'مرفوضة','waitlisted'=>'قائمة انتظار'];
    $canReview = auth()->user()->can('applications.review');
    $canReject = auth()->user()->can('applications.reject');
@endphp

{{-- فلاتر --}}
<form method="GET" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 mb-6">
    <div class="flex flex-wrap gap-4 items-end">
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">الحالة</label>
            <select name="status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">جميع الحالات</option>
                @foreach($statusLabels as $val => $label)
                <option value="{{ $val }}" {{ request('status') === $val ? 'selected' : '' }}>{{ $label }} ({{ $counts[$val] ?? 0 }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">نوع الطالب</label>
            <select name="type" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">الكل</option>
                <option value="new" {{ request('type') === 'new' ? 'selected' : '' }}>جديد ({{ $kinds['new'] }})</option>
                <option value="old" {{ request('type') === 'old' ? 'selected' : '' }}>قديم ({{ $kinds['old'] }})</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">الجنس</label>
            <select name="gender" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">الكل</option>
                <option value="male" {{ request('gender') === 'male' ? 'selected' : '' }}>ذكور</option>
                <option value="female" {{ request('gender') === 'female' ? 'selected' : '' }}>إناث</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">الترتيب</label>
            <select name="sort" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="latest" {{ request('sort', 'latest') === 'latest' ? 'selected' : '' }}>الأحدث تقديماً</option>
                <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>الأسبق تقديماً</option>
                <option value="score" {{ request('sort') === 'score' ? 'selected' : '' }}>الأعلى نقاطاً</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">بحث</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="اسم الطالب أو البريد..." class="border border-gray-300 rounded-lg px-3 py-2 text-sm w-52">
        </div>
        <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white px-5 py-2 rounded-lg text-sm font-medium">بحث</button>
        @if(request()->hasAny(['status','search','type','gender','sort']))
        <a href="{{ route('admin.applications.index') }}" class="text-sm text-gray-500 hover:underline self-center">مسح الفلتر</a>
        @endif
    </div>
</form>

<form method="POST" action="{{ route('admin.applications.bulk') }}" id="bulk-form">
@csrf
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3">
        <h3 class="font-semibold text-gray-700">الطلبات ({{ $applications->total() }})</h3>

        @if($canReview)
        <div class="flex flex-wrap items-center gap-2 text-sm" id="bulk-bar">
            <span class="text-gray-500">المحدد: <strong id="sel-count">0</strong></span>
            <select name="action" id="bulk-action" class="border border-gray-300 rounded-lg px-2 py-1.5 text-sm">
                <option value="pending_payment">قبول (ينتظر الدفع)</option>
                <option value="waitlisted">نقل لقائمة الانتظار</option>
                @if($canReject)<option value="rejected">رفض</option>@endif
                <option value="submitted">إعادة للمراجعة</option>
            </select>
            <input type="text" name="rejection_reason" id="bulk-reason" placeholder="سبب الرفض" class="hidden border border-gray-300 rounded-lg px-2 py-1.5 text-sm w-44">
            <button class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-1.5 rounded-lg text-sm" onclick="return confirm('تطبيق الإجراء على الطلبات المحددة؟')">تطبيق</button>
        </div>
        @endif
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-200">
                    @if($canReview)<th class="px-4 py-3 w-8"><input type="checkbox" id="check-all"></th>@endif
                    <th class="text-right px-4 py-3 font-medium text-gray-600">الطالب</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">النوع</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">الحالة</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">الدرجة</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">تاريخ التقديم</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">إجراء</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($applications as $app)
                <tr class="hover:bg-gray-50">
                    @if($canReview)<td class="px-4 py-3"><input type="checkbox" name="ids[]" value="{{ $app->id }}" class="row-check"></td>@endif
                    <td class="px-4 py-3">
                        <p class="font-medium text-gray-800">{{ $app->student->name }}</p>
                        <p class="text-xs text-gray-400">{{ $app->student->email }} · {{ $app->student->gender === 'female' ? 'إناث' : 'ذكور' }}</p>
                    </td>
                    <td class="px-4 py-3 text-gray-600">{{ $app->kind_arabic }}</td>
                    <td class="px-4 py-3">
                        <span class="text-xs font-medium px-2 py-1 rounded-full
                            {{ $app->status_color === 'green' ? 'bg-green-100 text-green-700' :
                               ($app->status_color === 'yellow' ? 'bg-yellow-100 text-yellow-700' :
                               ($app->status_color === 'red' ? 'bg-red-100 text-red-700' :
                               ($app->status_color === 'blue' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-700'))) }}">
                            {{ $app->status_arabic }}@if($app->status === 'waitlisted' && $app->waitlist_position) <span dir="ltr" class="inline-block">#{{ $app->waitlist_position }}</span>@endif
                        </span>
                        @if($app->isManual())<span class="text-[10px] bg-indigo-100 text-indigo-700 px-1.5 py-0.5 rounded-full mr-1">يدوي</span>@endif
                    </td>
                    <td class="px-4 py-3 font-medium {{ $app->score >= 70 ? 'text-green-600' : ($app->score >= 50 ? 'text-yellow-600' : 'text-gray-500') }}">{{ $app->score ?? '—' }}</td>
                    <td class="px-4 py-3 text-gray-500">{{ $app->submitted_at ? $app->submitted_at->format('j/n/Y') : '—' }}</td>
                    <td class="px-4 py-3"><a href="{{ route('admin.applications.show', $app) }}" class="text-blue-600 hover:underline text-xs font-medium">مراجعة</a></td>
                </tr>
                @empty
                <tr><td colspan="7" class="px-4 py-16 text-center text-gray-400">لا توجد طلبات</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($applications->hasPages())
    <div class="px-5 py-4 border-t border-gray-100">{{ $applications->withQueryString()->links() }}</div>
    @endif
</div>
</form>

<script>
const checks = () => [...document.querySelectorAll('.row-check')];
const upd = () => { const c = document.getElementById('sel-count'); if (c) c.textContent = checks().filter(x => x.checked).length; };
document.getElementById('check-all')?.addEventListener('change', e => { checks().forEach(c => c.checked = e.target.checked); upd(); });
document.addEventListener('change', e => { if (e.target.classList.contains('row-check')) upd(); });
const act = document.getElementById('bulk-action'), rsn = document.getElementById('bulk-reason');
act?.addEventListener('change', () => { const r = act.value === 'rejected'; rsn.classList.toggle('hidden', !r); rsn.required = r; });
document.getElementById('bulk-form')?.addEventListener('submit', e => { if (!checks().some(c => c.checked)) { e.preventDefault(); alert('حدّد طلباً واحداً على الأقل'); } });
</script>
@endsection
