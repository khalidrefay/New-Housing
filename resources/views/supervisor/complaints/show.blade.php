@extends('layouts.supervisor')
@section('title', 'تفاصيل الشكوى')
@section('page-title', 'تفاصيل الشكوى')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    {{-- بيانات الشكوى --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <div class="flex items-center gap-3 mb-4">
            <span class="text-xs font-medium px-3 py-1 rounded-full
                {{ $complaint->status_color === 'green' ? 'bg-green-100 text-green-700' :
                   ($complaint->status_color === 'yellow' ? 'bg-yellow-100 text-yellow-700' :
                   ($complaint->status_color === 'blue' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-700')) }}">
                {{ $complaint->status_arabic }}
            </span>
            <span class="text-xs bg-gray-100 text-gray-600 px-3 py-1 rounded-full">{{ $complaint->type_arabic }}</span>
            <span class="text-xs bg-gray-100 text-gray-600 px-3 py-1 rounded-full">أولوية {{ $complaint->priority_arabic }}</span>
        </div>

        <h2 class="text-xl font-bold text-gray-800 mb-2">{{ $complaint->title }}</h2>
        <p class="text-gray-600 leading-relaxed mb-4">{{ $complaint->body }}</p>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 p-4 bg-gray-50 rounded-xl text-sm">
            <div><p class="text-gray-400 text-xs">المُبلِّغ</p><p class="font-medium">{{ $complaint->reporter->name }}</p></div>
            <div><p class="text-gray-400 text-xs">العمارة</p><p class="font-medium">{{ $complaint->building->name }}</p></div>
            <div><p class="text-gray-400 text-xs">تاريخ الرفع</p><p class="font-medium">{{ $complaint->created_at->format('j/n/Y') }}</p></div>
            @if($complaint->room)
            <div><p class="text-gray-400 text-xs">الغرفة</p><p class="font-medium">{{ $complaint->room->room_number }}</p></div>
            @endif
        </div>

        {{-- الصور --}}
        @if($complaint->images && count($complaint->images) > 0)
        <div class="mt-4">
            <p class="text-sm font-medium text-gray-600 mb-2">📸 الصور المرفقة</p>
            <div class="grid grid-cols-3 gap-3">
                @foreach($complaint->images as $img)
                <a href="{{ route('complaints.image', [$complaint, $loop->index]) }}" target="_blank">
                    <img src="{{ route('complaints.image', [$complaint, $loop->index]) }}" class="rounded-lg border object-cover h-32 w-full hover:opacity-80 transition-opacity">
                </a>
                @endforeach
            </div>
        </div>
        @endif
    </div>

    {{-- ملاحظة الإدارة --}}
    @if($complaint->admin_note)
    <div class="bg-blue-50 border border-blue-200 rounded-xl p-5">
        <p class="text-sm font-semibold text-blue-700 mb-2">📝 ملاحظة الإدارة</p>
        <p class="text-blue-800">{{ $complaint->admin_note }}</p>
    </div>
    @endif

    {{-- تحديث الحالة (للمشرف) --}}
    @if(in_array($complaint->status, ['open', 'in_progress', 'pending_feedback']))
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <h3 class="font-semibold text-gray-700 mb-4">تحديث حالة الشكوى</h3>
        <form method="POST" action="{{ route('supervisor.complaints.update-status', $complaint) }}">
            @csrf
            @method('PATCH')
            <textarea name="admin_note" rows="2" maxlength="1000" placeholder="ملاحظة تظهر للطالب (اختياري)" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm mb-3"></textarea>
            <div class="flex gap-3">
                <select name="status" class="flex-1 border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-300">
                    <option value="in_progress" {{ $complaint->status === 'in_progress' ? 'selected' : '' }}>جارية المعالجة</option>
                    <option value="pending_feedback" {{ $complaint->status === 'pending_feedback' ? 'selected' : '' }}>تنتظر التقييم</option>
                    @if($complaint->user_id === auth()->id())<option value="closed">مغلقة</option>@endif
                </select>
                <button type="submit"
                        class="bg-teal-700 hover:bg-teal-800 text-white px-5 py-2.5 rounded-lg text-sm font-medium">
                    تحديث
                </button>
            </div>
        </form>
    </div>
    @endif

    @include('partials.complaint-comments')

    <div class="text-center">
        <a href="{{ route('supervisor.complaints.index') }}" class="text-teal-600 hover:underline text-sm">
            ← العودة للشكاوى
        </a>
    </div>
</div>
@endsection
