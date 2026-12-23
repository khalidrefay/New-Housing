@extends('layouts.admin')
@section('title', 'قائمة الانتظار')
@section('page-title', 'قائمة الانتظار والمتأخرون في الدفع')

@section('content')
@php $canReject = auth()->user()->can('applications.reject'); $kindLabel = ['new' => 'الطلاب الجدد', 'old' => 'الطلاب القدامى', 'unknown' => 'نوع غير محدد']; @endphp

{{-- المتأخرون في الدفع --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm mb-8 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="font-semibold text-gray-700">المقبولون بانتظار الدفع ({{ $pending->count() }})</h3>
            <p class="text-xs text-gray-500 mt-0.5">من لم يدفع أو لم يُكمل، يمكن إلغاء قبوله فتُرقّى الدفعة التالية من قائمة الانتظار (من نفس الفئة أولاً).</p>
        </div>
        @if($canReject && $overdue->isNotEmpty())
        <form method="POST" action="{{ route('admin.waitlist.release') }}" onsubmit="return confirm('إلغاء قبول {{ $overdue->count() }} طالب تجاوزوا المهلة وترقية بدلاء من الانتظار؟')">
            @csrf <input type="hidden" name="all_overdue" value="1">
            <button class="bg-red-600 hover:bg-red-700 text-white text-sm px-4 py-2 rounded-lg">إلغاء المتأخرين ({{ $overdue->count() }}) وترقية البدلاء</button>
        </form>
        @endif
    </div>
    <table class="w-full text-sm">
        <thead><tr class="bg-gray-50 border-b border-gray-200">
            <th class="text-right px-4 py-3 font-medium text-gray-600">الطالب</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">النوع</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">آخر موعد للدفع</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">إجراء</th>
        </tr></thead>
        <tbody class="divide-y divide-gray-50">
        @forelse($pending as $a)
            @php $late = $a->payment_due_at && $a->payment_due_at->isPast(); @endphp
            <tr>
                <td class="px-4 py-3"><a href="{{ route('admin.applications.show', $a) }}" class="font-medium text-blue-700 hover:underline">{{ $a->student->name }}</a>
                    <span class="text-xs text-gray-400 mr-1">{{ $a->student->gender === 'female' ? 'إناث' : 'ذكور' }}</span></td>
                <td class="px-4 py-3 text-gray-600">{{ $a->kind_arabic }}</td>
                <td class="px-4 py-3 {{ $late ? 'text-red-600 font-semibold' : 'text-gray-600' }}">
                    {{ $a->payment_due_at?->format('Y-m-d') ?? 'غير محدد' }} {{ $late ? '(متأخر)' : '' }}
                </td>
                <td class="px-4 py-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <form method="POST" action="{{ route('admin.waitlist.extend', $a) }}" class="flex items-center gap-1">
                            @csrf @method('PATCH')
                            <input type="number" name="days" min="1" max="60" value="3" class="w-14 border border-gray-300 rounded px-2 py-1 text-xs">
                            <button class="text-xs text-blue-600 hover:underline">تمديد (يوم)</button>
                        </form>
                        @if($canReject)
                        <form method="POST" action="{{ route('admin.waitlist.release') }}" onsubmit="return confirm('إلغاء قبول هذا الطالب وترقية بديل؟')">
                            @csrf <input type="hidden" name="ids[]" value="{{ $a->id }}">
                            <button class="text-xs text-red-600 hover:underline">إلغاء وترقية بديل</button>
                        </form>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">لا يوجد مقبولون بانتظار الدفع</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{-- قوائم الانتظار --}}
<div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
@foreach($lists as $g => $l)
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between gap-3">
            <div>
                <h3 class="font-semibold text-gray-700">قائمة انتظار {{ $l['label'] }}</h3>
                <p class="text-xs text-gray-500">مقاعد شاغرة الآن: <strong>{{ $l['capacity'] }}</strong></p>
            </div>
            @can('applications.review')
            <form method="POST" action="{{ route('admin.waitlist.fill') }}">
                @csrf <input type="hidden" name="gender" value="{{ $g }}">
                <button class="bg-slate-800 hover:bg-slate-900 text-white text-xs px-3 py-2 rounded-lg disabled:opacity-40" {{ $l['capacity'] > 0 && $l['groups']->isNotEmpty() ? '' : 'disabled' }}>
                    ملء الشاغر (الأول في الترتيب)
                </button>
            </form>
            @endcan
        </div>
        @forelse($l['groups'] as $kind => $items)
        <div class="px-5 py-2 bg-gray-50 border-y border-gray-100 text-xs font-semibold text-gray-600 flex items-center justify-between">
            <span>{{ $kindLabel[$kind] ?? $kind }} ({{ $items->count() }})</span>
            @if(in_array($kind, ['new', 'old']))
            @can('applications.review')
            <form method="POST" action="{{ route('admin.waitlist.fill') }}">@csrf
                <input type="hidden" name="gender" value="{{ $g }}"><input type="hidden" name="kind" value="{{ $kind }}">
                <button class="text-xs text-slate-700 hover:underline disabled:opacity-40 disabled:no-underline" {{ $l['capacity'] > 0 ? '' : 'disabled' }}>ملء الشاغر من هذه الفئة</button>
            </form>
            @endcan
            @endif
        </div>
        <table class="w-full text-sm">
            <tbody class="divide-y divide-gray-50">
            @foreach($items as $a)
                <tr>
                    <td class="px-4 py-2.5 w-12 text-orange-600 font-semibold" dir="ltr">#{{ $a->waitlist_position }}</td>
                    <td class="px-2 py-2.5"><a href="{{ route('admin.applications.show', $a) }}" class="text-blue-700 hover:underline">{{ $a->student->name }}</a>
                        @if($a->isManual())<span class="text-[10px] bg-indigo-100 text-indigo-700 px-1.5 py-0.5 rounded-full mr-1">يدوي</span>@endif</td>
                    <td class="px-2 py-2.5 text-gray-500 text-xs">{{ $a->score }} نقطة</td>
                    @can('applications.review')
                    <td class="px-2 py-2.5">
                        <div class="flex items-center gap-1 justify-end">
                            @foreach(['up' => 'chevron-up', 'down' => 'chevron-down'] as $dir => $ar)
                            <form method="POST" action="{{ route('admin.waitlist.move', $a) }}">@csrf @method('PATCH')
                                <input type="hidden" name="direction" value="{{ $dir }}">
                                <button class="w-6 h-6 border border-gray-300 rounded text-xs hover:bg-gray-50"><x-icon :name="$ar" class="w-3.5 h-3.5 mx-auto"/></button>
                            </form>
                            @endforeach
                            <form method="POST" action="{{ route('admin.waitlist.promote', $a) }}" onsubmit="return confirm('نقل {{ $a->student->name }} إلى مرحلة الدفع الآن؟')">@csrf
                                <button class="text-xs text-green-700 hover:underline mr-2">ترقية</button>
                            </form>
                        </div>
                    </td>
                    @endcan
                </tr>
            @endforeach
            </tbody>
        </table>
        @empty
        <p class="px-5 py-10 text-center text-gray-400 text-sm">قائمة الانتظار فارغة</p>
        @endforelse
    </div>
@endforeach
</div>
@endsection
