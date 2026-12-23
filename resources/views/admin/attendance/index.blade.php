@extends('layouts.admin')
@section('title', 'سجل الحضور')
@section('page-title', 'سجل الحضور اليومي')

@section('content')
<form method="GET" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 mb-6 flex flex-wrap gap-4 items-end">
    <label class="text-sm text-gray-700">العمارة <select name="building_id" class="block mt-1 border border-gray-300 rounded-lg px-3 py-2 text-sm">@foreach($buildings as $b)<option value="{{ $b->id }}" @selected($building?->id === $b->id)>{{ $b->name }}</option>@endforeach</select></label>
    <label class="text-sm text-gray-700">التاريخ <input type="date" name="date" value="{{ $date }}" max="{{ now()->toDateString() }}" class="block mt-1 border border-gray-300 rounded-lg px-3 py-2 text-sm"></label>
    <button class="bg-slate-800 hover:bg-slate-900 text-white px-5 py-2 rounded-lg text-sm font-medium">عرض</button>
</form>
<div class="bg-white rounded-xl border border-gray-200 shadow-sm divide-y divide-gray-100">
    @forelse($records as $r)
    <div class="px-5 py-3 flex flex-wrap items-center gap-3">
        <div class="flex-1 min-w-[12rem]"><p class="font-medium text-sm">{{ $r->student->name }}</p><p class="text-xs text-gray-400">سجّله: {{ $r->recorder?->name ?? '—' }}</p></div>
        @can('attendance.edit')
        <form method="POST" action="{{ route('admin.attendance.update', $r) }}" class="flex flex-wrap gap-2">
            @csrf @method('PATCH')
            <select name="status" aria-label="حالة {{ $r->student->name }}" class="border border-gray-300 rounded-lg px-2 py-1.5 text-sm">@foreach(['present' => 'حاضر', 'absent' => 'غائب', 'excused' => 'بإذن'] as $k => $l)<option value="{{ $k }}" @selected($r->status === $k)>{{ $l }}</option>@endforeach</select>
            <input name="note" value="{{ $r->note }}" maxlength="200" placeholder="ملاحظة" class="border border-gray-300 rounded-lg px-2 py-1.5 text-sm">
            <button class="bg-slate-100 hover:bg-slate-200 px-4 py-1.5 rounded-lg text-sm">حفظ</button>
        </form>
        @else
        <x-status :color="$r->status_color">{{ $r->status_arabic }}</x-status>
        @endcan
    </div>
    @empty
    <p class="px-5 py-12 text-center text-sm text-gray-400">لم يُسجَّل حضور لهذه العمارة في هذا اليوم</p>
    @endforelse
</div>
@endsection
