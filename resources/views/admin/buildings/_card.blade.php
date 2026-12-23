@php
$rate    = $building->occupancyRate();
$occupied= $building->occupiedBeds();
$total   = $building->totalBeds();
$barColor= $rate >= 90 ? 'bg-red-500' : ($rate >= 60 ? 'bg-yellow-500' : 'bg-green-500');
@endphp

<div class="bg-white rounded-xl border border-gray-200 shadow-sm hover:shadow-md transition p-5">
    <div class="flex items-start justify-between mb-4">
        <div>
            <h4 class="font-bold text-gray-800 text-lg">{{ $building->name }}</h4>
            <p class="text-sm text-gray-500">
                {{ $building->floors_count }} دور
                @if($building->supervisor)
                    — مشرف: {{ $building->supervisor->name }}
                @else
                    — <span class="text-orange-500">بدون مشرف</span>
                @endif
            </p>
        </div>
        <span class="w-9 h-9 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center"><x-icon name="building" class="w-5 h-5"/></span>
    </div>

    {{-- نسبة الإشغال --}}
    <div class="mb-4">
        <div class="flex justify-between text-xs text-gray-500 mb-1">
            <span>الإشغال</span>
            <span>{{ $occupied }} / {{ $total }} سرير (<span dir="ltr" class="inline-block">{{ $rate }}%</span>)</span>
        </div>
        <div class="w-full bg-gray-100 rounded-full h-2">
            <div class="{{ $barColor }} h-2 rounded-full transition-all" style="width: {{ $rate }}%"></div>
        </div>
    </div>

    {{-- أزرار --}}
    <div class="flex gap-2">
        <a href="{{ route('admin.buildings.show', $building) }}"
           class="flex-1 text-center text-sm bg-blue-50 text-blue-700 py-2 rounded-lg hover:bg-blue-100">
            تفاصيل
        </a>
        <a href="{{ route('admin.buildings.edit', $building) }}"
           class="flex-1 text-center text-sm bg-gray-50 text-gray-700 py-2 rounded-lg hover:bg-gray-100">
            تعديل
        </a>
    </div>
</div>
