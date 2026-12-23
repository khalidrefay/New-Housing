@extends('layouts.supervisor')
@section('title', 'الشكاوى والصيانة')
@section('page-title', 'الشكاوى والصيانة')

@section('content')

{{-- أزرار فوق --}}
<div class="flex justify-between items-center mb-6">
    <div class="flex gap-2 flex-wrap">
        @foreach(['all' => 'الكل', 'open' => 'مفتوحة', 'in_progress' => 'قيد المعالجة', 'pending_feedback' => 'تنتظر التقييم', 'closed' => 'مغلقة'] as $val => $label)
        <a href="{{ request()->fullUrlWithQuery(['status' => $val === 'all' ? '' : $val]) }}"
           class="px-4 py-2 rounded-lg text-sm font-medium transition-colors
                  {{ (request('status', '') === ($val === 'all' ? '' : $val)) ? 'bg-teal-700 text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' }}">
            {{ $label }}
        </a>
        @endforeach
    </div>
    <a href="{{ route('supervisor.complaints.create') }}"
       class="bg-teal-700 hover:bg-teal-800 text-white px-5 py-2 rounded-lg text-sm font-medium flex items-center gap-2">
        <x-icon name="plus" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>شكوى جديدة
    </a>
</div>

@if(session('success'))
<div class="bg-green-50 border border-green-300 rounded-xl p-4 mb-6 flex items-center gap-3">
    <span><x-icon name="check" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/></span>
    <p class="text-green-800">{{ session('success') }}</p>
</div>
@endif

{{-- قائمة الشكاوى --}}
<div class="space-y-4">
    @forelse($complaints as $complaint)
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 hover:shadow-md transition-shadow">
        <div class="flex items-start justify-between gap-4">
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-3 mb-2">
                    <span class="text-xs font-medium px-2 py-0.5 rounded-full
                        {{ $complaint->status_color === 'green' ? 'bg-green-100 text-green-700' :
                           ($complaint->status_color === 'yellow' ? 'bg-yellow-100 text-yellow-700' :
                           ($complaint->status_color === 'blue' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-700')) }}">
                        {{ $complaint->status_arabic }}
                    </span>
                    <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full">{{ $complaint->type_arabic }}</span>
                </div>
                <h3 class="font-semibold text-gray-800 mb-1">{{ $complaint->title }}</h3>
                <p class="text-sm text-gray-500 line-clamp-2">{{ $complaint->body }}</p>
                <div class="flex items-center gap-4 mt-2 text-xs text-gray-400">
                    <span><x-icon name="building" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>{{ $complaint->building->name }}</span>
                    <span><x-icon name="user" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>{{ $complaint->reporter->name }}</span>
                    <span><x-icon name="clock" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>{{ $complaint->created_at->diffForHumans() }}</span>
                </div>
            </div>
            <a href="{{ route('supervisor.complaints.show', $complaint) }}"
               class="shrink-0 bg-teal-50 hover:bg-teal-100 text-teal-700 px-4 py-2 rounded-lg text-sm font-medium">
                عرض
            </a>
        </div>
    </div>
    @empty
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-16 text-center">
        <x-icon name="wrench" class="w-12 h-12 mx-auto mb-3 text-gray-300"/>
        <p class="text-gray-500">لا توجد شكاوى</p>
    </div>
    @endforelse
</div>

{{-- Pagination --}}
<div class="mt-6">
    {{ $complaints->links() }}
</div>

@endsection
