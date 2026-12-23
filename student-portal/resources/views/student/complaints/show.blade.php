@extends('layouts.student')
@section('title', 'تفاصيل الشكوى')
@section('page-title', 'الشكوى #' . $complaint->id)

@section('content')
<div class="card">
    <div class="flex flex-wrap items-center gap-2 mb-3">
        <x-status :color="$complaint->status_color">{{ $complaint->status_arabic }}</x-status>
        <x-status>{{ $complaint->type_arabic }}</x-status>
        <x-status>أولوية {{ $complaint->priority_arabic }}</x-status>
    </div>
    <h2 class="text-lg font-bold text-gray-800">{{ $complaint->title }}</h2>
    <p class="text-xs text-gray-400 mt-1 mb-4">{{ $complaint->building->name }}{{ $complaint->room ? ' — شقة ' . $complaint->room->apartment->apartment_number . ' — غرفة ' . $complaint->room->room_number : '' }} · {{ $complaint->created_at->format('Y-m-d H:i') }}</p>
    <p class="text-gray-700 leading-relaxed whitespace-pre-line">{{ $complaint->body }}</p>
    @if($complaint->images)
    <div class="mt-4 grid grid-cols-3 gap-3">
        @foreach($complaint->images as $img)
        <a href="{{ route('student.complaints.image', [$complaint, $loop->index]) }}" target="_blank"><img src="{{ route('student.complaints.image', [$complaint, $loop->index]) }}" alt="صورة مرفقة {{ $loop->iteration }}" class="rounded-lg border object-cover h-28 w-full"></a>
        @endforeach
    </div>
    @endif
    @if($complaint->admin_note)
    <p class="mt-4 bg-blue-50 border border-blue-200 rounded-lg p-3 text-sm text-blue-900"><strong>ملاحظة الإدارة:</strong> {{ $complaint->admin_note }}</p>
    @endif
</div>

@can('feedback', $complaint)
<form method="POST" action="{{ route('student.complaints.feedback', $complaint) }}" class="card border-indigo-300 space-y-3">
    @csrf
    <h3 class="font-semibold text-gray-800">هل تم حل المشكلة؟</h3>
    <textarea name="comment" rows="2" class="field" placeholder="تعليق (مطلوب إذا لم تُحل المشكلة)" aria-label="تعليق">{{ old('comment') }}</textarea>
    @error('comment')<p class="text-red-600 text-xs">{{ $message }}</p>@enderror
    <div class="flex flex-wrap gap-3">
        <button name="resolved" value="1" class="btn">نعم، أغلق الشكوى</button>
        <button name="resolved" value="0" class="btn-light">لا، ما زالت قائمة</button>
    </div>
</form>
@endcan

@include('partials.complaint-comments')
<a href="{{ route('student.complaints.index') }}" class="text-sm text-indigo-600 hover:underline inline-block">العودة للشكاوى</a>
@endsection
