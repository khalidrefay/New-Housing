@extends('layouts.admin')
@section('title', 'التقارير')
@section('page-title', 'التقارير')

@section('content')
<form method="GET" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 mb-6">
    <div class="flex flex-wrap gap-4 items-end">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">الشهر</label>
            <input type="month" name="month" value="{{ $month }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">العمارة</label>
            <select name="building_id" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                <option value="">كل العمارات</option>
                @foreach($buildings as $b)
                <option value="{{ $b->id }}" {{ (int) $buildingId === $b->id ? 'selected' : '' }}>
                    {{ $b->branch?->name }} — {{ $b->name }} ({{ $b->gender_arabic }})
                </option>
                @endforeach
            </select>
        </div>
        <button class="bg-slate-800 hover:bg-slate-900 text-white px-5 py-2 rounded-lg text-sm font-medium">عرض التقرير</button>
        @can('reports.export')
        @can('attendance.view-all')
        <a href="{{ route('admin.reports.export', ['month' => $month, 'building_id' => $buildingId]) }}"
           class="bg-green-600 hover:bg-green-700 text-white px-5 py-2 rounded-lg text-sm font-medium">تصدير الحضور (Excel)</a>
        @endcan
        @endcan
    </div>
</form>

{{-- الإشغال --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm mb-6 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100"><h3 class="font-semibold text-gray-700">إشغال العمارات</h3></div>
    <table class="w-full text-sm">
        <thead><tr class="bg-gray-50 border-b border-gray-200">
            <th class="text-right px-4 py-3 font-medium text-gray-600">الفرع</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">العمارة</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">النوع</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">الأسرّة</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">المشغول</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600 w-48">نسبة الإشغال</th>
        </tr></thead>
        <tbody class="divide-y divide-gray-100">
        @forelse($occupancy as $o)
            <tr>
                <td class="px-4 py-3 text-gray-600">{{ $o['building']->branch?->name ?? '—' }}</td>
                <td class="px-4 py-3 font-medium text-gray-800">{{ $o['building']->name }}</td>
                <td class="px-4 py-3 text-gray-600">{{ $o['building']->gender_arabic }}</td>
                <td class="px-4 py-3">{{ $o['total'] }}</td>
                <td class="px-4 py-3">{{ $o['occupied'] }}</td>
                <td class="px-4 py-3">
                    <div class="flex items-center gap-2">
                        <div class="flex-1 h-2 bg-gray-100 rounded-full overflow-hidden"><div class="h-full bg-blue-600" style="width: {{ $o['rate'] }}%"></div></div>
                        <span class="text-xs text-gray-600 w-12" dir="ltr">{{ $o['rate'] }}%</span>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-10 text-center text-gray-400">لا توجد عمارات</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    @can('attendance.view-all')
    {{-- الحضور --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100"><h3 class="font-semibold text-gray-700">الحضور حسب العمارة</h3></div>
        <table class="w-full text-sm">
            <thead><tr class="bg-gray-50 border-b border-gray-200">
                <th class="text-right px-4 py-3 font-medium text-gray-600">العمارة</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">حضور</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">غياب</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">بإذن</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">المعدل</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse($attendanceRows as $row)
                @php $tot = $row->present + $row->absent + $row->excused; $rate = $tot ? round($row->present / $tot * 100) : 0; @endphp
                <tr>
                    <td class="px-4 py-3 font-medium text-gray-800">{{ $buildings->firstWhere('id', $row->building_id)?->name ?? '—' }}</td>
                    <td class="px-4 py-3 text-green-700">{{ $row->present }}</td>
                    <td class="px-4 py-3 text-red-700">{{ $row->absent }}</td>
                    <td class="px-4 py-3 text-amber-700">{{ $row->excused }}</td>
                    <td class="px-4 py-3 font-semibold {{ $rate >= 75 ? 'text-green-600' : ($rate >= 50 ? 'text-yellow-600' : 'text-red-600') }}" dir="ltr">{{ $rate }}%</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-10 text-center text-gray-400">لا يوجد حضور مسجّل في هذا الشهر</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{-- أعلى الغيابات --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100"><h3 class="font-semibold text-gray-700">أكثر الطلاب غياباً</h3></div>
        <table class="w-full text-sm">
            <tbody class="divide-y divide-gray-100">
            @forelse($topAbsent as $t)
                <tr>
                    <td class="px-4 py-3 text-gray-800">{{ $t->student?->name ?? '—' }}</td>
                    <td class="px-4 py-3 text-red-700 font-semibold text-left">{{ $t->absences }} يوم</td>
                </tr>
            @empty
                <tr><td class="px-4 py-10 text-center text-gray-400">لا يوجد غياب مسجّل</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @endcan

    {{-- الشكاوى --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm lg:col-span-2">
        <div class="px-5 py-4 border-b border-gray-100"><h3 class="font-semibold text-gray-700">الشكاوى والصيانة خلال الشهر</h3></div>
        <div class="p-5 grid grid-cols-2 md:grid-cols-4 gap-4 text-center">
            @foreach(['total' => ['الإجمالي', 'text-gray-800'], 'open' => ['مفتوحة', 'text-red-600'], 'in_progress' => ['قيد المعالجة', 'text-yellow-600'], 'closed' => ['مُغلقة', 'text-green-600']] as $k => [$l, $c])
            <div class="bg-gray-50 rounded-lg p-4"><p class="text-2xl font-bold {{ $c }}">{{ $complaintStats[$k] }}</p><p class="text-xs text-gray-500 mt-1">{{ $l }}</p></div>
            @endforeach
        </div>
        @php $types = ['electrical' => 'كهرباء', 'plumbing' => 'سباكة', 'cleaning' => 'نظافة', 'security' => 'أمن', 'other' => 'أخرى']; @endphp
        @if($complaintStats['by_type']->isNotEmpty())
        <div class="px-5 pb-5 flex flex-wrap gap-2">
            @foreach($complaintStats['by_type'] as $type => $n)
            <span class="text-xs bg-slate-100 text-slate-700 px-3 py-1 rounded-full">{{ $types[$type] ?? $type }}: {{ $n }}</span>
            @endforeach
        </div>
        @endif
    </div>
</div>
@endsection
