@extends('layouts.admin')
@section('title', $building->name)
@section('page-title', 'عمارة: ' . $building->name)

@section('content')

{{-- Header Card --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 mb-6 flex flex-wrap gap-6 items-center justify-between">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">{{ $building->name }}</h2>
        <p class="text-gray-500 mt-1">
            {{ $building->gender_arabic }}  •
            {{ $building->floors_count }} دور  •
            مشرف: {{ $building->supervisor?->name ?? 'غير مُسند' }}
        </p>
    </div>
    <div class="flex gap-4 text-center">
        <div class="bg-blue-50 rounded-lg px-5 py-3">
            <div class="text-2xl font-bold text-blue-700">{{ $stats['total_beds'] }}</div>
            <div class="text-xs text-blue-500 mt-0.5">إجمالي الأسرة</div>
        </div>
        <div class="bg-green-50 rounded-lg px-5 py-3">
            <div class="text-2xl font-bold text-green-700">{{ $stats['occupied_beds'] }}</div>
            <div class="text-xs text-green-500 mt-0.5">مشغولة</div>
        </div>
        <div class="bg-gray-50 rounded-lg px-5 py-3">
            <div class="text-2xl font-bold text-gray-700">{{ $stats['total_beds'] - $stats['occupied_beds'] }}</div>
            <div class="text-xs text-gray-500 mt-0.5">فارغة</div>
        </div>
        <div class="bg-purple-50 rounded-lg px-5 py-3">
            <div class="text-2xl font-bold text-purple-700">{{ $stats['rate'] }}%</div>
            <div class="text-xs text-purple-500 mt-0.5">نسبة الإشغال</div>
        </div>
    </div>
    <a href="{{ route('admin.buildings.edit', $building) }}"
       class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium px-4 py-2 rounded-lg">
        ✏️ تعديل
    </a>
</div>

{{-- الأدوار والشقق والغرف --}}
<div class="space-y-4">
@foreach($building->floors as $floor)
<div class="bg-white rounded-xl border border-gray-200 shadow-sm">
    <div class="px-5 py-3 bg-slate-50 border-b border-gray-200 rounded-t-xl">
        <h3 class="font-semibold text-gray-700">الدور {{ $floor->floor_number }}</h3>
    </div>

    <div class="p-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
    @foreach($floor->apartments as $apt)
    <div class="border border-gray-100 rounded-lg p-3">
        <p class="text-xs font-semibold text-gray-500 mb-2">شقة {{ $apt->apartment_number }}</p>
        <div class="space-y-1">
        @foreach($apt->rooms as $room)
        @php
            $beds     = $room->beds;
            $occupied = $beds->whereNotNull('user_id')->count();
            $total    = $beds->count();
        @endphp
        <div class="bg-gray-50 rounded px-3 py-1.5 text-xs">
        <div class="flex items-center justify-between">
            <span>غرفة {{ $room->room_number }} ({{ $room->type_arabic }})</span>
            <div class="flex items-center gap-1">
                @foreach($beds as $bed)
                <span title="{{ $bed->student?->name ?? 'فارغ' }}"
                      class="w-5 h-5 rounded-full flex items-center justify-center text-xs font-bold
                             {{ $bed->isOccupied() ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-400' }}">
                    {{ $bed->bed_number }}
                </span>
                @endforeach
            </div>
        </div>
        @can('buildings.manage')
        @php $off = in_array($room->status, ['maintenance', 'inactive'], true); @endphp
        <form method="POST" action="{{ route('admin.rooms.update-status', $room) }}" class="mt-1.5">
            @csrf @method('PATCH')
            <select name="status" onchange="this.form.submit()" aria-label="حالة الغرفة {{ $room->room_number }}"
                    class="w-full border rounded px-1.5 py-1 {{ $off ? 'border-amber-400 bg-amber-50 text-amber-800' : 'border-gray-200 text-gray-500' }}">
                <option value="available" @selected(!$off)>{{ $off ? 'إعادة للخدمة' : $room->status_arabic }}</option>
                <option value="maintenance" @selected($room->status === 'maintenance')>صيانة</option>
                <option value="inactive" @selected($room->status === 'inactive')>معطّلة</option>
            </select>
        </form>
        @endcan
        </div>
        @endforeach
        </div>
    </div>
    @endforeach
    </div>
</div>
@endforeach
</div>

<div class="mt-4 text-xs text-gray-400 flex items-center gap-4">
    <span><span class="inline-block w-4 h-4 rounded-full bg-blue-500 ml-1"></span> سرير مشغول</span>
    <span><span class="inline-block w-4 h-4 rounded-full bg-gray-200 ml-1"></span> سرير فارغ</span>
</div>

@endsection
