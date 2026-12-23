@extends('layouts.admin')
@section('title', 'إضافة عمارة')
@section('page-title', 'إضافة عمارة جديدة')

@section('content')
<div class="max-w-2xl">
<form action="{{ route('admin.buildings.store') }}" method="POST"
      class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-6">
    @csrf

    @if(isset($branches) && $branches->isNotEmpty())
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">الفرع *</label>
        <select name="branch_id" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            <option value="">اختر الفرع...</option>
            @foreach($branches as $br)
            <option value="{{ $br->id }}" {{ old('branch_id')==$br->id?'selected':'' }}>{{ $br->name }}</option>
            @endforeach
        </select>
        @error('branch_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
    @endif

    {{-- الاسم والجنس --}}
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">اسم العمارة *</label>
            <input type="text" name="name" value="{{ old('name') }}" required
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                   placeholder="مثال: عمارة A">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">الجنس *</label>
            <select name="gender" required
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                <option value="">اختر...</option>
                <option value="male" {{ old('gender')=='male'?'selected':'' }}>🧑 ذكور</option>
                <option value="female" {{ old('gender')=='female'?'selected':'' }}>👩 إناث</option>
            </select>
        </div>
    </div>

    {{-- المشرف --}}
    @error('supervisor_id')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">المشرف المُسند (اختياري)</label>
        <select name="supervisor_id"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            <option value="">— بدون مشرف —</option>
            @foreach($supervisors as $sup)
            <option value="{{ $sup->id }}" {{ old('supervisor_id')==$sup->id?'selected':'' }}>
                {{ $sup->name }}
            </option>
            @endforeach
        </select>
    </div>

    <hr class="border-gray-200">
    <h3 class="font-semibold text-gray-700">🏗️ هيكل العمارة (يُولَّد تلقائياً)</h3>

    {{-- عدد الأدوار + قيم افتراضية تُملأ بها الجداول أدناه --}}
    <div class="grid grid-cols-3 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">عدد الأدوار *</label>
            <input type="number" id="floors_count" value="4" min="1" max="30"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">شقق / دور (افتراضي)</label>
            <input type="number" id="default_apts" value="4" min="1" max="20"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">غرف / شقة (افتراضي)</label>
            <input type="number" id="default_rooms" value="3" min="1" max="10"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
        </div>
    </div>
    <div class="flex items-center justify-between">
        <p class="text-xs text-gray-500">القيم الافتراضية تُطبَّق على كل الأدوار، ثم عدّل أي دور أو شقة بشكل مستقل.</p>
        <button type="button" id="apply-defaults"
                class="text-sm border border-gray-300 hover:bg-gray-50 text-gray-700 px-3 py-1.5 rounded-lg">
            تطبيق على الكل
        </button>
    </div>
    @error('floors')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
    @error('floors.*')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
    @error('floors.*.*')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror

    {{-- تفاصيل كل دور (تُولَّد بالجافاسكربت) --}}
    <div id="floors-grid" class="space-y-3"></div>
    {{-- نوع الغرف --}}
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">نوع الغرف *</label>
        <div class="flex flex-wrap gap-4">
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="radio" name="room_type" value="double" checked class="text-blue-600">
                <span class="text-sm">كلها مزدوجة (سريران)</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="radio" name="room_type" value="single" class="text-blue-600">
                <span class="text-sm">كلها فردية (سرير واحد)</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="radio" name="room_type" value="mixed" class="text-blue-600">
                <span class="text-sm">مختلطة بنسبة</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="radio" name="room_type" value="count" class="text-blue-600">
                <span class="text-sm">مختلطة بعدد محدد</span>
            </label>
        </div>
    </div>

    {{-- نسبة المزدوج (للمختلطة فقط) --}}
    <div id="mixed-ratio" class="hidden">
        <label class="block text-sm font-medium text-gray-700 mb-1">نسبة الغرف المزدوجة (%)</label>
        <input type="number" name="double_ratio" value="{{ old('double_ratio',50) }}"
               min="0" max="100"
               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
    </div>

    {{-- عدد الفردية (للعدد المحدد فقط) --}}
    <div id="single-count" class="hidden">
        <label class="block text-sm font-medium text-gray-700 mb-1">عدد الغرف الفردية في العمارة كلها (الباقي مزدوج)</label>
        <input type="number" name="single_count" value="{{ old('single_count', 0) }}" min="0" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        <p class="text-xs text-gray-500 mt-1">تُخصَّص الفردية بدءاً من أول غرف الدور الأول.</p>
    </div>
    @error('single_count')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror

    {{-- ملاحظات --}}
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">ملاحظات</label>
        <textarea name="notes" rows="2"
                  class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">{{ old('notes') }}</textarea>
    </div>

    {{-- Preview --}}
    <div class="bg-blue-50 rounded-lg p-4 text-sm text-blue-800" id="preview">
        <strong>ملخص:</strong> <strong id="p-floors">0</strong> دور ·
        <strong id="p-apts">0</strong> شقة ·
        <strong id="p-total">0</strong> غرفة
    </div>

    <div class="flex gap-3">
        <button type="submit"
                class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-6 py-2.5 rounded-lg">
            إنشاء العمارة
        </button>
        <a href="{{ route('admin.buildings.index') }}"
           class="border border-gray-300 text-gray-700 font-medium px-6 py-2.5 rounded-lg hover:bg-gray-50">
            إلغاء
        </a>
    </div>
</form>
</div>

<script>
// إظهار/إخفاء نسبة المزدوج
document.querySelectorAll('[name="room_type"]').forEach(r => {
    r.addEventListener('change', () => {
        document.getElementById('mixed-ratio').classList.toggle('hidden', r.value !== 'mixed');
        document.getElementById('single-count').classList.toggle('hidden', r.value !== 'count');
    });
});
// ── بناء جدول الأدوار/الشقق/الغرف ──────────────────────────────
const grid = document.getElementById('floors-grid');
const clamp = (v, min, max) => Math.min(max, Math.max(min, parseInt(v) || min));
const cls = 'w-16 border border-gray-300 rounded-lg px-2 py-1 text-sm text-center focus:ring-2 focus:ring-blue-500';

// حالة البيانات: state[floorIndex] = [roomsOfApt1, roomsOfApt2, ...]
let state = @json(old('floors') ? array_values(array_map('array_values', old('floors'))) : []);

function render() {
    grid.innerHTML = '';
    state.forEach((apts, fi) => {
        const card = document.createElement('div');
        card.className = 'border border-gray-200 rounded-lg p-3';
        card.innerHTML = `
            <div class="flex items-center justify-between mb-2">
                <span class="font-semibold text-gray-700 text-sm">الدور ${fi + 1}</span>
                <label class="flex items-center gap-2 text-xs text-gray-600">عدد الشقق
                    <input type="number" min="1" max="20" value="${apts.length}" data-floor="${fi}" class="apts-count ${cls}">
                </label>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                ${apts.map((rooms, ai) => `
                    <label class="flex items-center justify-between gap-2 bg-gray-50 rounded-lg px-2 py-1.5 text-xs text-gray-600">
                        شقة ${fi + 1}${String(ai + 1).padStart(2, '0')}
                        <input type="number" min="1" max="10" required value="${rooms}"
                               name="floors[${fi + 1}][${ai + 1}]" data-floor="${fi}" data-apt="${ai}" class="rooms ${cls}">
                    </label>`).join('')}
            </div>`;
        grid.appendChild(card);
    });
    updatePreview();
}

function updatePreview() {
    const apts = state.reduce((n, a) => n + a.length, 0);
    const rooms = state.reduce((n, a) => n + a.reduce((x, y) => x + y, 0), 0);
    document.getElementById('p-floors').textContent = state.length;
    document.getElementById('p-apts').textContent   = apts;
    document.getElementById('p-total').textContent  = rooms;
}

function buildDefaults() {
    const floors = clamp(document.getElementById('floors_count').value, 1, 30);
    const apts   = clamp(document.getElementById('default_apts').value, 1, 20);
    const rooms  = clamp(document.getElementById('default_rooms').value, 1, 10);
    state = Array.from({length: floors}, () => Array(apts).fill(rooms));
    render();
}

// تغيير عدد الأدوار: نحافظ على ما أُدخل ونضيف/نحذف من الآخر
document.getElementById('floors_count').addEventListener('input', e => {
    const n = clamp(e.target.value, 1, 30);
    const apts = clamp(document.getElementById('default_apts').value, 1, 20);
    const rooms = clamp(document.getElementById('default_rooms').value, 1, 10);
    while (state.length < n) state.push(Array(apts).fill(rooms));
    state.length = n;
    render();
});
document.getElementById('apply-defaults').addEventListener('click', buildDefaults);

grid.addEventListener('input', e => {
    const t = e.target, fi = +t.dataset.floor;
    if (t.classList.contains('rooms')) {
        state[fi][+t.dataset.apt] = clamp(t.value, 1, 10);
        updatePreview();
    }
});
// عدد شقق الدور: عند الانتهاء من الكتابة (change) لتجنب فقدان التركيز
grid.addEventListener('change', e => {
    const t = e.target;
    if (t.classList.contains('apts-count')) {
        const fi = +t.dataset.floor, n = clamp(t.value, 1, 20);
        const rooms = clamp(document.getElementById('default_rooms').value, 1, 10);
        while (state[fi].length < n) state[fi].push(rooms);
        state[fi].length = n;
        render();
    }
});

if (!state.length) buildDefaults(); else { document.getElementById('floors_count').value = state.length; render(); }
</script>
@endsection
