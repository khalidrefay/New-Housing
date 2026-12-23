@extends('layouts.admin')
@section('title', 'التعديل اليدوي')
@section('page-title', 'التعديل اليدوي على التوزيع')

@section('content')
@php $genderLabel = ['male' => 'ذكور', 'female' => 'إناث']; @endphp

<div class="mb-4"><a href="{{ route('admin.distribution.index') }}" class="text-sm text-blue-600 hover:underline"><x-icon name="chevron-right" class="w-3.5 h-3.5 inline-block ml-1 align-text-bottom"/>التوزيع التلقائي</a></div>

{{-- قائمة الانتظار --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm mb-8 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3">
        <h3 class="font-semibold text-gray-700"><x-icon name="clock" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>قائمة الانتظار</h3>
        <div class="flex gap-2">
            @foreach($genderLabel as $g => $label)
            <form method="POST" action="{{ route('admin.distribution.promote') }}">
                @csrf <input type="hidden" name="gender" value="{{ $g }}">
                <button class="text-xs bg-yellow-100 hover:bg-yellow-200 text-yellow-800 px-3 py-1.5 rounded-lg">ترقية المنتظرين ({{ $label }}) للسعة المتاحة</button>
            </form>
            @endforeach
        </div>
    </div>
    @foreach($genderLabel as $g => $label)
        @php $list = $waitlist->get($g, collect()); @endphp
        <div class="px-5 py-2 bg-gray-50 text-sm font-semibold text-gray-600">{{ $label }} ({{ $list->count() }})</div>
        @forelse($list as $app)
        <div class="px-5 py-3 border-b border-gray-50 flex flex-wrap items-center gap-3">
            <span class="w-7 h-7 rounded-full bg-yellow-100 text-yellow-800 text-xs font-bold flex items-center justify-center">{{ $app->waitlist_position ?? '-' }}</span>
            <div class="flex-1 min-w-[160px]">
                <p class="font-medium text-sm">{{ $app->student->name }}</p>
                <p class="text-xs text-gray-400">النقاط: {{ $app->score }}</p>
            </div>
            <form method="POST" action="{{ route('admin.distribution.assign', $app) }}" class="flex gap-2">
                @csrf
                <select name="bed_id" required data-gender="{{ $g }}" class="bed-select border border-gray-300 rounded-lg px-2 py-1.5 text-xs w-72">
                    <option value="">اختر سريراً فارغاً لتسكينه...</option>
                </select>
                <button class="text-xs bg-green-100 hover:bg-green-200 text-green-800 px-3 py-1.5 rounded-lg">تسكين</button>
            </form>
        </div>
        @empty
        <p class="px-5 py-4 text-sm text-gray-400">لا يوجد منتظرون</p>
        @endforelse
    @endforeach
</div>

{{-- المُسكَّنون --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3">
        <h3 class="font-semibold text-gray-700"><x-icon name="home" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>الطلاب المُسكَّنون</h3>
        <form method="GET" class="flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="بحث بالاسم..."
                   class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm">
            <button class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-1.5 rounded-lg text-sm">بحث</button>
        </form>
    </div>
    @forelse($beds as $bed)
    @php $st = $bed->student; $g = $st->gender; $waiters = $waitlist->get($g, collect()); @endphp
    <div class="px-5 py-4 border-b border-gray-50">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
            <div>
                <p class="font-medium text-sm">{{ $st->name }} <span class="text-xs text-gray-400">({{ $genderLabel[$g] ?? '' }})</span></p>
                <p class="text-xs text-gray-500">{{ $service->bedLabel($bed) }}</p>
            </div>
            <form method="POST" action="{{ route('admin.distribution.remove', $st) }}"
                  onsubmit="return confirm('إزالة {{ $st->name }} من الغرفة وإعادته لقائمة الانتظار؟')">
                @csrf @method('DELETE')
                <button class="text-xs bg-red-100 hover:bg-red-200 text-red-700 px-3 py-1.5 rounded-lg">إزالة من الغرفة</button>
            </form>
        </div>
        <div class="flex flex-wrap gap-4">
            <form method="POST" action="{{ route('admin.distribution.move', $st) }}" class="flex gap-2">
                @csrf @method('PATCH')
                <select name="bed_id" required data-gender="{{ $g }}" class="bed-select border border-gray-300 rounded-lg px-2 py-1.5 text-xs w-64">
                    <option value="">نقل إلى سرير فارغ...</option>
                </select>
                <button class="text-xs bg-blue-100 hover:bg-blue-200 text-blue-800 px-3 py-1.5 rounded-lg">نقل</button>
            </form>
            @if($waiters->count())
            <form method="POST" action="{{ route('admin.distribution.swap', $st) }}" class="flex gap-2"
                  onsubmit="return confirm('استبدال {{ $st->name }} بالطالب المختار من قائمة الانتظار؟')">
                @csrf @method('PATCH')
                <select name="application_id" required class="border border-gray-300 rounded-lg px-2 py-1.5 text-xs w-56">
                    <option value="">استبدال بـ (من الانتظار)...</option>
                    @foreach($waiters as $w)<option value="{{ $w->id }}">{{ $w->student->name }} ({{ $w->score }})</option>@endforeach
                </select>
                <button class="text-xs bg-purple-100 hover:bg-purple-200 text-purple-800 px-3 py-1.5 rounded-lg">استبدال</button>
            </form>
            @endif
        </div>
    </div>
    @empty
    <p class="px-5 py-12 text-center text-gray-400 text-sm">لا يوجد طلاب مُسكَّنون</p>
    @endforelse
    @if($beds->hasPages())<div class="px-5 py-4">{{ $beds->links() }}</div>@endif
</div>

<script>
// تعبئة قوائم الأسرة الفارغة عند أول فتح (لتخفيف حجم الصفحة)
const FREE_BEDS = @json($freeBeds);
document.querySelectorAll('.bed-select').forEach(sel => {
    const fill = () => {
        if (sel.dataset.filled) return;
        (FREE_BEDS[sel.dataset.gender] || []).forEach(b => sel.add(new Option(b.label, b.id)));
        sel.dataset.filled = '1';
    };
    sel.addEventListener('focus', fill);
    sel.addEventListener('mousedown', fill);
});
</script>
@endsection
