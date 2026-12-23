@extends('layouts.supervisor')
@section('title', 'سجل الحضور')
@section('page-title', 'سجل الحضور — ' . \Carbon\Carbon::parse($date)->translatedFormat('j F Y'))

@section('content')

{{-- اختيار العمارة والتاريخ --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 mb-6">
    <form method="GET" class="flex flex-wrap gap-4 items-end">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">العمارة</label>
            <select name="building_id" onchange="this.form.submit()"
                    class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-300 min-w-[160px]">
                @foreach($buildings as $b)
                <option value="{{ $b->id }}" {{ $building->id == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">التاريخ</label>
            <input type="date" name="date" value="{{ $date }}" max="{{ now()->toDateString() }}"
                   onchange="this.form.submit()"
                   class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-300">
        </div>
        <a href="{{ route('supervisor.attendance.monthly') }}"
           class="text-sm text-teal-600 hover:underline self-center">
            عرض التقرير الشهري <x-icon name="chevron-left" class="w-3.5 h-3.5 inline-block mr-1 align-text-bottom"/>
        </a>
    </form>
</div>

{{-- ملخص اليوم --}}
<div class="grid grid-cols-3 gap-4 mb-6">
    <div class="bg-green-50 border border-green-200 rounded-xl p-4 text-center">
        <div class="text-3xl font-bold text-green-700">{{ $attendances->get('present', collect())->count() }}</div>
        <div class="text-sm text-green-600 mt-1"><x-icon name="check" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>حاضر</div>
    </div>
    <div class="bg-red-50 border border-red-200 rounded-xl p-4 text-center">
        <div class="text-3xl font-bold text-red-700">{{ $attendances->get('absent', collect())->count() }}</div>
        <div class="text-sm text-red-600 mt-1"><x-icon name="x" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>غائب</div>
    </div>
    <div class="bg-orange-50 border border-orange-200 rounded-xl p-4 text-center">
        <div class="text-3xl font-bold text-orange-700">{{ $attendances->get('excused', collect())->count() }}</div>
        <div class="text-sm text-orange-600 mt-1"><x-icon name="clipboard" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>معذور</div>
    </div>
</div>

{{-- تفاصيل الحضور --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100">
        <h3 class="font-semibold text-gray-700"><x-icon name="building" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>{{ $building->name }} — سجل الحضور</h3>
    </div>

    @foreach(['present' => ['الحاضرون', 'green'], 'absent' => ['الغائبون', 'red'], 'excused' => ['المعذورون', 'orange']] as $status => [$label, $color])
    @if($attendances->has($status) && $attendances->get($status)->count() > 0)
    <div class="px-5 py-3 bg-{{ $color }}-50 border-b border-gray-100">
        <p class="text-sm font-semibold text-{{ $color }}-700">{{ $label }} ({{ $attendances->get($status)->count() }})</p>
    </div>
    @foreach($attendances->get($status) as $att)
    <div class="px-5 py-3 border-b border-gray-50 flex items-center justify-between">
        <div>
            <p class="font-medium text-sm text-gray-800">{{ $att->student->name }}</p>
            @if($att->note)
            <p class="text-xs text-gray-400 mt-0.5">{{ $att->note }}</p>
            @endif
        </div>
        <span class="text-xs px-2 py-0.5 rounded-full bg-{{ $color }}-100 text-{{ $color }}-700">
            {{ $att->status_arabic }}
        </span>
    </div>
    @endforeach
    @endif
    @endforeach
</div>

@endsection
