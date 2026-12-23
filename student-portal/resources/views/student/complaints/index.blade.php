@extends('layouts.student')
@section('title', 'الشكاوى')
@section('page-title', 'الشكاوى وطلبات الصيانة')

@section('content')
@if($housed)
<a href="{{ route('student.complaints.create') }}" class="btn">شكوى أو طلب صيانة جديد</a>
@else
<div class="card text-sm text-gray-600">يمكنك تقديم الشكاوى بعد تسكينك في غرفة.</div>
@endif

@if($complaints->isNotEmpty())
<div class="card !p-0 divide-y divide-gray-100">
    @foreach($complaints as $c)
    <a href="{{ route('student.complaints.show', $c) }}" class="flex items-center justify-between gap-3 px-5 py-4 hover:bg-gray-50">
        <div class="min-w-0">
            <p class="font-medium text-gray-800 truncate">{{ $c->title }}</p>
            <p class="text-xs text-gray-400 mt-0.5">#{{ $c->id }} · {{ $c->type_arabic }} · {{ $c->created_at->diffForHumans() }}</p>
        </div>
        <x-status :color="$c->status_color" class="shrink-0">{{ $c->status_arabic }}</x-status>
    </a>
    @endforeach
</div>
{{ $complaints->links() }}
@elseif($housed)
<p class="text-sm text-gray-500">لم تقدّم أي شكوى بعد.</p>
@endif
@endsection
