@extends('layouts.supervisor')
@section('title', 'التقارير الشهرية')
@section('page-title', 'التقارير الشهرية')

@section('content')

{{-- فلتر الشهر --}}
<form method="GET" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 mb-6">
    <div class="flex flex-wrap gap-4 items-end">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">الشهر</label>
            <input type="month" name="month" value="{{ $month }}"
                   class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-300">
        </div>
        <button type="submit" class="bg-teal-700 hover:bg-teal-800 text-white px-5 py-2 rounded-lg text-sm font-medium">
            عرض التقرير
        </button>
        <a href="{{ route('supervisor.reports.export', ['month' => $month]) }}"
           class="bg-green-600 hover:bg-green-700 text-white px-5 py-2 rounded-lg text-sm font-medium flex items-center gap-2">
            <x-icon name="download" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>تصدير Excel
        </a>
    </div>
</form>

<div class="text-sm font-medium text-gray-500 mb-4">
    تقرير شهر: {{ \Carbon\Carbon::parse($month)->translatedFormat('F Y') }}
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    {{-- إحصائيات الحضور --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <div class="px-5 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-700"><x-icon name="calendar" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>ملخص الحضور</h3>
        </div>
        <div class="p-5 space-y-4">
            <div class="flex justify-between items-center">
                <span class="text-sm text-gray-600">أيام الحضور المسجلة</span>
                <span class="font-bold text-gray-800">{{ $attendanceStats['days_recorded'] }}</span>
            </div>
            <div class="flex justify-between items-center">
                <span class="text-sm text-green-600"><x-icon name="check" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>إجمالي الحضور</span>
                <span class="font-bold text-green-700">{{ $attendanceStats['total_present'] }}</span>
            </div>
            <div class="flex justify-between items-center">
                <span class="text-sm text-red-600"><x-icon name="x" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>إجمالي الغياب</span>
                <span class="font-bold text-red-700">{{ $attendanceStats['total_absent'] }}</span>
            </div>
            <div class="flex justify-between items-center">
                <span class="text-sm text-orange-600"><x-icon name="clipboard" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>إجمالي الأعذار</span>
                <span class="font-bold text-orange-700">{{ $attendanceStats['total_excused'] }}</span>
            </div>
            <hr>
            <div class="flex justify-between items-center">
                <span class="text-sm font-medium text-gray-700">معدل الحضور العام</span>
                @php
                    $total = $attendanceStats['total_present'] + $attendanceStats['total_absent'] + $attendanceStats['total_excused'];
                    $rate = $total > 0 ? round(($attendanceStats['total_present'] / $total) * 100) : 0;
                @endphp
                <span class="font-bold text-lg {{ $rate >= 75 ? 'text-green-600' : ($rate >= 50 ? 'text-yellow-600' : 'text-red-600') }}">
                    <span dir="ltr" class="inline-block">{{ $rate }}%</span>
                </span>
            </div>
            <div class="w-full h-3 bg-gray-200 rounded-full overflow-hidden">
                <div class="h-full rounded-full {{ $rate >= 75 ? 'bg-green-500' : ($rate >= 50 ? 'bg-yellow-500' : 'bg-red-500') }}"
                     style="width: {{ $rate }}%"></div>
            </div>
        </div>
    </div>

    {{-- إحصائيات الشكاوى --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <div class="px-5 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-700"><x-icon name="wrench" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>ملخص الشكاوى</h3>
        </div>
        <div class="p-5 space-y-4">
            <div class="flex justify-between items-center">
                <span class="text-sm text-gray-600">إجمالي الشكاوى</span>
                <span class="font-bold text-gray-800">{{ $complaintStats['total'] }}</span>
            </div>
            <div class="flex justify-between items-center">
                <span class="text-sm text-red-600"><span class="inline-block w-2 h-2 rounded-full bg-red-500 ml-1.5"></span> مفتوحة</span>
                <span class="font-bold text-red-700">{{ $complaintStats['open'] }}</span>
            </div>
            <div class="flex justify-between items-center">
                <span class="text-sm text-yellow-600"><span class="inline-block w-2 h-2 rounded-full bg-yellow-500 ml-1.5"></span> جارية</span>
                <span class="font-bold text-yellow-700">{{ $complaintStats['in_progress'] }}</span>
            </div>
            <div class="flex justify-between items-center">
                <span class="text-sm text-green-600"><span class="inline-block w-2 h-2 rounded-full bg-green-500 ml-1.5"></span> مغلقة</span>
                <span class="font-bold text-green-700">{{ $complaintStats['closed'] }}</span>
            </div>
            <hr>
            <div>
                <p class="text-sm font-medium text-gray-700 mb-2">توزيع حسب النوع</p>
                @foreach($complaintStats['by_type'] as $type => $count)
                <div class="flex justify-between items-center text-sm mt-1">
                    <span class="text-gray-500">{{ ['electrical'=>'كهرباء','plumbing'=>'سباكة','cleaning'=>'نظافة','security'=>'أمن','other'=>'أخرى'][$type] ?? $type }}</span>
                    <span class="font-medium">{{ $count }}</span>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

{{-- أعلى الغيابات --}}
@if(count($topAbsentStudents) > 0)
<div class="mt-6 bg-white rounded-xl border border-gray-200 shadow-sm">
    <div class="px-5 py-4 border-b border-gray-100">
        <h3 class="font-semibold text-gray-700"><x-icon name="alert" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>الطلاب الأكثر غياباً</h3>
    </div>
    <div class="divide-y divide-gray-50">
        @foreach($topAbsentStudents as $i => $row)
        <div class="px-5 py-3 flex items-center gap-4">
            <span class="w-6 h-6 rounded-full bg-red-100 text-red-700 text-xs font-bold flex items-center justify-center">{{ $i+1 }}</span>
            <span class="flex-1 font-medium text-sm">{{ $row->student->name ?? '—' }}</span>
            <span class="text-sm text-red-600 font-bold">{{ $row->absent }} غيابات</span>
        </div>
        @endforeach
    </div>
</div>
@endif

@endsection
