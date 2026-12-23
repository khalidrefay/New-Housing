@extends('layouts.supervisor')
@section('title', 'تقرير الحضور الشهري')
@section('page-title', 'تقرير الحضور الشهري')

@section('content')

{{-- فلاتر الشهر والعمارة --}}
<form method="GET" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 mb-6">
    <div class="flex flex-wrap gap-4 items-end">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">الشهر</label>
            <input type="month" name="month" value="{{ $month }}"
                   class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-300">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">العمارة</label>
            <select name="building_id" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-300 min-w-[160px]">
                <option value="">جميع العمارات</option>
                @foreach($buildings as $b)
                <option value="{{ $b->id }}" {{ request('building_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit"
                class="bg-teal-700 hover:bg-teal-800 text-white px-5 py-2 rounded-lg text-sm font-medium">
            عرض
        </button>
        <a href="{{ route('supervisor.reports.export', ['month' => $month, 'building_id' => request('building_id')]) }}"
           class="bg-green-600 hover:bg-green-700 text-white px-5 py-2 rounded-lg text-sm font-medium flex items-center gap-2">
            <x-icon name="download" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>تصدير Excel
        </a>
    </div>
</form>

{{-- ملخص الشهر --}}
@if($attendance->count() > 0)
<div class="grid grid-cols-3 gap-4 mb-6">
    <div class="bg-green-50 border border-green-200 rounded-xl p-4 text-center">
        <div class="text-2xl font-bold text-green-700">{{ $totalPresent }}</div>
        <div class="text-sm text-green-600 mt-1">إجمالي الحضور</div>
    </div>
    <div class="bg-red-50 border border-red-200 rounded-xl p-4 text-center">
        <div class="text-2xl font-bold text-red-700">{{ $totalAbsent }}</div>
        <div class="text-sm text-red-600 mt-1">إجمالي الغياب</div>
    </div>
    <div class="bg-orange-50 border border-orange-200 rounded-xl p-4 text-center">
        <div class="text-2xl font-bold text-orange-700">{{ $totalExcused }}</div>
        <div class="text-sm text-orange-600 mt-1">إجمالي الأعذار</div>
    </div>
</div>

{{-- جدول الحضور --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100">
        <h3 class="font-semibold text-gray-700"><x-icon name="chart" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>تفاصيل حضور الطلاب — {{ \Carbon\Carbon::parse($month)->translatedFormat('F Y') }}</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-200">
                    <th class="text-right px-4 py-3 font-medium text-gray-600">الطالب</th>
                    <th class="text-center px-4 py-3 font-medium text-green-600"><x-icon name="check" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>حضور</th>
                    <th class="text-center px-4 py-3 font-medium text-red-600"><x-icon name="x" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>غياب</th>
                    <th class="text-center px-4 py-3 font-medium text-orange-600"><x-icon name="clipboard" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>معذور</th>
                    <th class="text-center px-4 py-3 font-medium text-gray-600">نسبة الحضور</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($attendance as $row)
                @php
                    $total = $row->present + $row->absent + $row->excused;
                    $rate = $total > 0 ? round(($row->present / $total) * 100) : 0;
                @endphp
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium">{{ $row->student->name ?? '—' }}</td>
                    <td class="px-4 py-3 text-center text-green-700 font-bold">{{ $row->present }}</td>
                    <td class="px-4 py-3 text-center text-red-700 font-bold">{{ $row->absent }}</td>
                    <td class="px-4 py-3 text-center text-orange-700 font-bold">{{ $row->excused }}</td>
                    <td class="px-4 py-3 text-center">
                        <div class="flex items-center justify-center gap-2">
                            <div class="w-20 h-2 bg-gray-200 rounded-full overflow-hidden">
                                <div class="h-full rounded-full {{ $rate >= 75 ? 'bg-green-500' : ($rate >= 50 ? 'bg-yellow-500' : 'bg-red-500') }}"
                                     style="width: {{ $rate }}%"></div>
                            </div>
                            <span class="text-xs font-medium {{ $rate >= 75 ? 'text-green-700' : ($rate >= 50 ? 'text-yellow-700' : 'text-red-700') }}">
                                <span dir="ltr" class="inline-block">{{ $rate }}%</span>
                            </span>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@else
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-16 text-center">
    <x-icon name="calendar" class="w-12 h-12 mx-auto mb-3 text-gray-300"/>
    <p class="text-gray-500">لا توجد سجلات حضور لهذا الشهر</p>
</div>
@endif

@endsection
