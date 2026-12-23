@extends('layouts.student')
@section('title', 'الرئيسية')
@section('page-title', 'مرحباً، ' . explode(' ', auth()->user()->name)[0])

@section('content')
@php
    $status = $application?->status;
    $steps  = ['draft' => 'تعبئة الطلب', 'submitted' => 'المراجعة', 'pending_payment' => 'الدفع', 'payment_confirmed' => 'التوزيع', 'accepted' => 'السكن'];
    $done   = array_search($status === 'waitlisted' ? 'submitted' : ($status ?? 'draft'), array_keys($steps));
@endphp

<div class="card">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <h2 class="font-semibold text-gray-700">حالة طلب السكن{{ $application?->season ? ' — ' . $application->season->name : '' }}</h2>
        @if($application)<x-status :color="$application->status_color">{{ $application->status_arabic }}</x-status>@endif
    </div>

    @if($status !== 'rejected')
    <ol class="flex mb-6">
        @foreach(array_values($steps) as $i => $label)
        @php $on = $done !== false && $i <= $done; $complete = $done !== false && ($i < $done || $status === 'accepted'); @endphp
        <li class="flex-1 text-center" @if($i === $done) aria-current="step" @endif>
            <div class="flex items-center">
                <span class="h-0.5 flex-1 {{ $i === 0 ? 'invisible' : ($on ? 'bg-indigo-600' : 'bg-gray-200') }}"></span>
                <span class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold {{ $on ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-500' }}">{{ $complete ? '✓' : $i + 1 }}</span>
                <span class="h-0.5 flex-1 {{ $loop->last ? 'invisible' : ($complete ? 'bg-indigo-600' : 'bg-gray-200') }}"></span>
            </div>
            <span class="text-[11px] sm:text-xs mt-1.5 block {{ $on ? 'text-gray-800 font-medium' : 'text-gray-400' }}">{{ $label }}</span>
        </li>
        @endforeach
    </ol>
    @endif

    <div class="text-sm text-gray-600 leading-relaxed">
    @if(!$application)
        @if($season?->isOpen())
            <p class="mb-4">باب التقديم مفتوح{{ $season->apply_end ? ' حتى ' . $season->apply_end->format('Y-m-d') : '' }}. رسوم الموسم: {{ number_format($season->fee_amount) }} ج.م، ولا تُدفع إلا بعد القبول.</p>
            <a href="{{ route('student.application.edit') }}" class="btn">ابدأ التقديم</a>
        @else
            <p>باب التقديم مغلق حالياً{{ $season?->apply_start?->isFuture() ? '، ويفتح في ' . $season->apply_start->format('Y-m-d') : '' }}.</p>
        @endif
    @elseif($status === 'draft')
        <p class="mb-4">{{ $application->reviewed_at ? 'أعادت الإدارة فتح طلبك للتعديل. راجع البيانات ثم أعد الإرسال.' : 'طلبك محفوظ كمسودة ولن يُراجَع قبل إرساله.' }}</p>
        <a href="{{ route('student.application.edit') }}" class="btn">أكمل الطلب</a>
    @elseif($status === 'submitted')
        <p>وصل طلبك في {{ $application->submitted_at?->format('Y-m-d') }} وهو قيد المراجعة. سنُخطرك بالنتيجة على بريدك وهنا.</p>
    @elseif($status === 'pending_payment')
        <p class="mb-4">تم قبولك مبدئياً. سدّد الرسوم{{ $application->payment_due_at ? ' قبل ' . $application->payment_due_at->format('Y-m-d H:i') : '' }} لتأكيد مكانك.</p>
        <a href="{{ route('student.payment.show') }}" class="btn">الانتقال للدفع</a>
    @elseif($status === 'payment_confirmed')
        <p>تم تأكيد دفعك، وسيتم توزيعك على غرفة قريباً.</p>
    @elseif($status === 'waitlisted')
        <p>ترتيبك في قائمة الانتظار: <strong>{{ $application->waitlist_position ?? '—' }}</strong>. سنُخطرك فور توفر مكان، ولا يلزمك الدفع الآن.</p>
    @elseif($status === 'rejected')
        <p class="text-red-700">سبب الرفض: {{ $application->rejection_reason ?? 'غير محدد' }}</p>
    @elseif($status === 'accepted')
        <p>أنت مُسكَّن. بيانات غرفتك بالأسفل.</p>
    @endif
    </div>
</div>

@if($bed)
@php $room = $bed->room; $building = $room->apartment->floor->building; $mates = $room->beds->where('id', '!=', $bed->id)->pluck('student')->filter(); @endphp
<div class="card">
    <h2 class="font-semibold text-gray-700 mb-4">غرفتي</h2>
    <dl class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-sm">
        @foreach(['العمارة' => $building?->name, 'الدور' => $room->apartment->floor->floor_number, 'الشقة' => $room->apartment->apartment_number, 'الغرفة' => $room->room_number . ' (' . $room->type_arabic . ')', 'السرير' => $bed->bed_number, 'زميل الغرفة' => $mates->pluck('name')->implode('، ') ?: '—', 'المشرف' => $building?->supervisor?->name ?? '—', 'هاتف المشرف' => $building?->supervisor?->phone ?? '—'] as $k => $v)
        <div><dt class="text-gray-400 text-xs">{{ $k }}</dt><dd class="font-medium text-gray-800">{{ $v ?? '—' }}</dd></div>
        @endforeach
    </dl>
</div>
@endif

@if($complaints->isNotEmpty())
<div class="card">
    <div class="flex justify-between mb-3"><h2 class="font-semibold text-gray-700">آخر الشكاوى</h2><a href="{{ route('student.complaints.index') }}" class="text-sm text-indigo-600 hover:underline">عرض الكل</a></div>
    @foreach($complaints as $c)
    <a href="{{ route('student.complaints.show', $c) }}" class="flex justify-between items-center gap-3 py-2.5 border-t border-gray-100 text-sm hover:text-indigo-700">
        <span class="truncate">{{ $c->title }}</span><x-status :color="$c->status_color" class="shrink-0">{{ $c->status_arabic }}</x-status>
    </a>
    @endforeach
</div>
@endif
@endsection
