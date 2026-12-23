@extends('layouts.supervisor')
@section('title', 'الرئيسية')
@section('page-title', 'مرحباً، ' . auth()->user()->name)

@section('content')

{{-- بطاقات الإحصائيات --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-teal-200 p-5 shadow-sm">
        <div class="mb-3"><x-icon name="building" class="w-7 h-7 text-slate-600"/></div>
        <div class="text-3xl font-bold text-teal-700">{{ $stats['buildings_count'] }}</div>
        <div class="text-sm text-teal-600 mt-1">عمارات تحت إشرافك</div>
    </div>
    <div class="bg-white rounded-xl border border-blue-200 p-5 shadow-sm">
        <x-icon name="academic" class="w-8 h-8 mb-2 opacity-70"/>
        <div class="text-3xl font-bold text-blue-700">{{ $stats['students_count'] }}</div>
        <div class="text-sm text-blue-600 mt-1">إجمالي الطلاب</div>
    </div>
    <div class="bg-white rounded-xl border {{ $stats['today_recorded'] ? 'border-green-200' : 'border-orange-200' }} p-5 shadow-sm">
        <div class="mb-3"><x-icon :name="$stats['today_recorded'] ? 'check' : 'alert'" class="w-7 h-7"/></div>
        <div class="text-sm font-semibold {{ $stats['today_recorded'] ? 'text-green-700' : 'text-orange-700' }}">
            {{ $stats['today_recorded'] ? 'تم تسجيل الحضور' : 'لم يُسجَّل الحضور بعد' }}
        </div>
        <div class="text-xs text-gray-400 mt-1">{{ now()->translatedFormat('j F') }}</div>
    </div>
    <div class="bg-white rounded-xl border border-red-200 p-5 shadow-sm">
        <x-icon name="wrench" class="w-8 h-8 mb-2 opacity-70"/>
        <div class="text-3xl font-bold text-red-700">{{ $stats['open_complaints'] }}</div>
        <div class="text-sm text-red-600 mt-1">شكاوى مفتوحة</div>
    </div>
</div>

{{-- تنبيه تسجيل الحضور --}}
@if(!$stats['today_recorded'] && $stats['students_count'] > 0)
<div class="bg-orange-50 border border-orange-300 rounded-xl p-4 mb-6 flex items-center justify-between">
    <div class="flex items-center gap-3">
        <span class="text-2xl"><x-icon name="alert" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/></span>
        <div>
            <p class="font-semibold text-orange-800">لم يتم تسجيل الحضور اليوم بعد</p>
            <p class="text-sm text-orange-600">تذكّر تسجيل حضور الطلاب قبل نهاية اليوم</p>
        </div>
    </div>
    <a href="{{ route('supervisor.attendance.index') }}"
       class="bg-orange-600 hover:bg-orange-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
        سجّل الآن
    </a>
</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    {{-- غيابات اليوم --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <div class="px-5 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-700"><x-icon name="calendar" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>غيابات اليوم</h3>
        </div>
        <div class="divide-y divide-gray-50">
            @forelse($todayAbsences as $att)
            <div class="px-5 py-3 flex items-center justify-between">
                <div>
                    <p class="font-medium text-sm">{{ $att->student->name }}</p>
                    <p class="text-xs text-gray-400">{{ $att->note ?? 'بدون ملاحظة' }}</p>
                </div>
                <span class="text-xs bg-red-100 text-red-700 px-2 py-1 rounded-full">غائب</span>
            </div>
            @empty
            <p class="text-center text-gray-400 py-8 text-sm">
                {{ $stats['today_recorded'] ? 'جميع الطلاب حضروا اليوم' : 'لم يُسجَّل الحضور بعد' }}
            </p>
            @endforelse
        </div>
    </div>

    {{-- آخر الشكاوى --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="font-semibold text-gray-700"><x-icon name="wrench" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>شكاوى جديدة</h3>
            <a href="{{ route('supervisor.complaints.index') }}" class="text-sm text-teal-600 hover:underline">عرض الكل</a>
        </div>
        <div class="divide-y divide-gray-50">
            @forelse($recentComplaints as $complaint)
            <div class="px-5 py-3 flex items-center justify-between">
                <div>
                    <p class="font-medium text-sm">{{ $complaint->title }}</p>
                    <p class="text-xs text-gray-400">{{ $complaint->reporter->name }} — {{ $complaint->created_at->diffForHumans() }}</p>
                </div>
                <a href="{{ route('supervisor.complaints.show', $complaint) }}"
                   class="text-xs bg-teal-100 text-teal-700 px-3 py-1 rounded-full hover:bg-teal-200">
                    عرض
                </a>
            </div>
            @empty
            <p class="text-center text-gray-400 py-8 text-sm">لا توجد شكاوى جديدة</p>
            @endforelse
        </div>
    </div>
</div>

{{-- عماراتي --}}
<div class="mt-6">
    <h3 class="font-semibold text-gray-700 mb-3"><x-icon name="building" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>عماراتي</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($buildings as $b)
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
            <h4 class="font-bold text-gray-800 mb-1">{{ $b->name }}</h4>
            <p class="text-sm text-gray-500 mb-3">{{ $b->floors_count }} دور — {{ $b->gender === 'male' ? 'ذكور' : 'إناث' }}</p>
            <div class="flex gap-2">
                <a href="{{ route('supervisor.attendance.index', ['building_id'=>$b->id]) }}"
                   class="flex-1 text-center text-xs bg-teal-50 text-teal-700 py-2 rounded-lg hover:bg-teal-100">
                    الحضور
                </a>
                <a href="{{ route('supervisor.complaints.index', ['building_id'=>$b->id]) }}"
                   class="flex-1 text-center text-xs bg-gray-50 text-gray-700 py-2 rounded-lg hover:bg-gray-100">
                    الشكاوى
                </a>
            </div>
        </div>
        @endforeach
    </div>
</div>

@endsection
