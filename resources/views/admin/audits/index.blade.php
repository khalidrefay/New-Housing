@extends('layouts.admin')
@section('title', 'سجل التدقيق')
@section('page-title', 'سجل التدقيق')

@section('content')
@php
    $in   = 'border border-gray-300 rounded-lg px-3 py-2 text-sm';
    $show = fn ($v) => $v === null || $v === '' ? '—' : \Illuminate\Support\Str::limit(is_bool($v) ? ($v ? 'نعم' : 'لا') : (is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE)), 120);
@endphp
<form method="GET" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 mb-6 flex flex-wrap gap-3 items-end">
    <select name="model" aria-label="النوع" class="{{ $in }}"><option value="">كل الأنواع</option>@foreach($models as $k => $l)<option value="{{ $k }}" @selected(request('model') === $k)>{{ $l }}</option>@endforeach</select>
    <select name="event" aria-label="العملية" class="{{ $in }}"><option value="">كل العمليات</option>@foreach($events as $k => $l)<option value="{{ $k }}" @selected(request('event') === $k)>{{ $l }}</option>@endforeach</select>
    <input name="record" value="{{ request('record') }}" placeholder="رقم السجل" class="{{ $in }} w-28">
    <input name="user" value="{{ request('user') }}" placeholder="اسم المستخدم" class="{{ $in }}">
    <label class="text-xs text-gray-500">من <input type="date" name="from" value="{{ request('from') }}" class="{{ $in }}"></label>
    <label class="text-xs text-gray-500">إلى <input type="date" name="to" value="{{ request('to') }}" class="{{ $in }}"></label>
    <button class="bg-slate-800 hover:bg-slate-900 text-white px-5 py-2 rounded-lg text-sm font-medium">بحث</button>
</form>
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
    <table class="w-full text-sm">
        <thead><tr class="bg-gray-50 border-b border-gray-200">@foreach(['الوقت', 'المستخدم', 'العملية', 'السجل', 'التغييرات'] as $h)<th class="text-right px-4 py-3 font-medium text-gray-600">{{ $h }}</th>@endforeach</tr></thead>
        <tbody class="divide-y divide-gray-100">
        @forelse($audits as $a)
            <tr class="align-top">
                <td class="px-4 py-3 text-gray-500 whitespace-nowrap">{{ $a->created_at->format('Y-m-d H:i') }}</td>
                <td class="px-4 py-3">{{ $a->user?->name ?? 'النظام' }}<span class="block text-xs text-gray-400" dir="ltr">{{ $a->ip_address }}</span></td>
                <td class="px-4 py-3">{{ $events[$a->event] ?? $a->event }}</td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $models[class_basename($a->auditable_type)] ?? class_basename($a->auditable_type) }} #{{ $a->auditable_id }}</td>
                <td class="px-4 py-3 text-xs space-y-1">
                    @foreach(array_unique([...array_keys($a->old_values ?? []), ...array_keys($a->new_values ?? [])]) as $k)
                    <div><span class="text-gray-400" dir="ltr">{{ $k }}</span>: <span class="text-red-700">{{ $show($a->old_values[$k] ?? null) }}</span> ← <span class="text-green-700">{{ $show($a->new_values[$k] ?? null) }}</span></div>
                    @endforeach
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-12 text-center text-gray-400">لا توجد سجلات</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $audits->links() }}</div>
@endsection
