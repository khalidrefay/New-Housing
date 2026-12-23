@extends('layouts.supervisor')
@section('title', 'تسجيل الحضور')
@section('page-title', 'تسجيل الحضور — ' . \Carbon\Carbon::parse($date)->translatedFormat('j F Y'))

@section('content')

@if(session('success'))
<div class="bg-green-50 border border-green-300 rounded-xl p-4 mb-6 flex items-center gap-3">
    <span class="text-xl"><x-icon name="check" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/></span>
    <p class="text-green-800 font-medium">{{ session('success') }}</p>
</div>
@endif

@if($errors->has('error'))
<div class="bg-red-50 border border-red-300 rounded-xl p-4 mb-6 flex items-center gap-3">
    <span class="text-xl"><x-icon name="x" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/></span>
    <p class="text-red-800 font-medium">{{ $errors->first('error') }}</p>
</div>
@endif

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
    </form>
</div>

<form method="POST" action="{{ route('supervisor.attendance.record') }}">
    @csrf
    <input type="hidden" name="building_id" value="{{ $building->id }}">
    <input type="hidden" name="date" value="{{ $date }}">

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm mb-6 overflow-hidden">
        <div class="bg-teal-700 text-white px-5 py-4 flex items-center justify-between">
            <h2 class="font-bold text-lg"><x-icon name="building" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>{{ $building->name }}</h2>
            <div class="flex gap-2">
                <button type="button" onclick="markAll('present')"
                        class="text-xs bg-white/20 hover:bg-white/30 px-3 py-1.5 rounded-lg">
                    <x-icon name="check" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>تحديد الكل حاضر
                </button>
                <button type="button" onclick="markAll('absent')"
                        class="text-xs bg-white/20 hover:bg-white/30 px-3 py-1.5 rounded-lg">
                    <x-icon name="x" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>تحديد الكل غائب
                </button>
            </div>
        </div>

        <div class="divide-y divide-gray-50">
            @forelse($students as $bed)
            @php $student = $bed->student; @endphp
            <div class="px-5 py-4 flex flex-wrap items-center gap-4">
                <input type="hidden" name="attendance[{{ $student->id }}][student_id]" value="{{ $student->id }}">

                <div class="flex-1 min-w-0">
                    <p class="font-medium text-gray-800">{{ $student->name }}</p>
                    <p class="text-xs text-gray-400">
                        غرفة {{ $bed->room->room_number }} — {{ $bed->room->apartment->apartment_number }}
                    </p>
                </div>

                <div class="flex gap-2">
                    @foreach(['present' => ['check', 'green'], 'absent' => ['x', 'red'], 'excused' => ['clipboard', 'orange']] as $status => [$icon, $color])
                    <label class="cursor-pointer status-label">
                        <input type="radio" name="attendance[{{ $student->id }}][status]"
                               value="{{ $status }}" class="sr-only status-radio"
                               {{ $status === 'present' ? 'checked' : '' }}>
                        <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border text-sm font-medium transition-all
                                     {{ $status === 'present' ? "bg-{$color}-50 border-{$color}-300 text-{$color}-700" : 'border-gray-200 text-gray-400 bg-white' }}"
                              data-color="{{ $color }}">
                            <x-icon :name="$icon" class="w-4 h-4"/> {{ $status === 'present' ? 'حاضر' : ($status === 'absent' ? 'غائب' : 'معذور') }}
                        </span>
                    </label>
                    @endforeach
                </div>

                <div class="w-full md:w-64">
                    <input type="text" name="attendance[{{ $student->id }}][note]"
                           placeholder="ملاحظة (اختياري)"
                           class="w-full text-sm border border-gray-200 rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-teal-300">
                </div>
            </div>
            @empty
            <div class="px-5 py-10 text-center text-gray-400">
                <x-icon name="home" class="w-8 h-8 mb-2 opacity-70"/>
                <p>لا يوجد طلاب مسجلون في هذه العمارة</p>
            </div>
            @endforelse
        </div>
    </div>

    @if($students->count() > 0)
    <div class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50">
        <button type="submit"
                class="bg-teal-700 hover:bg-teal-800 text-white font-bold px-10 py-3 rounded-xl shadow-lg flex items-center gap-2 transition-colors">
            <x-icon name="tick" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>حفظ الحضور
        </button>
    </div>
    <div class="pb-20"></div>
    @endif
</form>

<script>
const colorMap = {present:'green', absent:'red', excused:'orange'};

document.querySelectorAll('.status-radio').forEach(radio => {
    radio.addEventListener('change', function() {
        const row = this.closest('.flex.gap-2');
        row.querySelectorAll('label span').forEach(span => {
            const c = span.dataset.color;
            span.className = `inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border text-sm font-medium transition-all border-gray-200 text-gray-400 bg-white`;
        });
        const val = this.value;
        const c = colorMap[val];
        const sel = this.nextElementSibling;
        sel.className = `inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border text-sm font-medium transition-all bg-${c}-50 border-${c}-300 text-${c}-700`;
    });
});

function markAll(status) {
    document.querySelectorAll(`.status-radio[value="${status}"]`).forEach(r => {
        r.checked = true;
        r.dispatchEvent(new Event('change'));
    });
}
</script>
@endsection
