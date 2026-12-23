@extends('layouts.admin')
@section('title', 'العمارات')
@section('page-title', 'العمارات والغرف')

@section('content')

<div class="flex items-center justify-between mb-6">
    <div class="flex gap-3">
        <span class="bg-blue-100 text-blue-700 text-sm font-medium px-3 py-1 rounded-full">
            {{ $buildings->where('gender','male')->count() }} عمارة ذكور
        </span>
        <span class="bg-pink-100 text-pink-700 text-sm font-medium px-3 py-1 rounded-full">
            {{ $buildings->where('gender','female')->count() }} عمارة إناث
        </span>
    </div>
    <a href="{{ route('admin.buildings.create') }}"
       class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg">
        + إضافة عمارة
    </a>
</div>

@if($buildings->isEmpty())
<div class="bg-white rounded-xl border border-gray-200 p-16 text-center">
    <x-icon name="building" class="w-14 h-14 mx-auto mb-3 text-gray-300"/>
    <p class="text-gray-500 text-lg mb-4">لا توجد عمارات مُعَدَّة بعد</p>
    <a href="{{ route('admin.buildings.create') }}"
       class="inline-block bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
        إضافة أول عمارة
    </a>
</div>
@else

{{-- ذكور --}}
@if($buildings->where('gender','male')->count())
<h3 class="font-semibold text-gray-600 mb-3">عمارات الذكور</h3>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
    @foreach($buildings->where('gender','male') as $building)
    @include('admin.buildings._card', ['building'=>$building])
    @endforeach
</div>
@endif

{{-- إناث --}}
@if($buildings->where('gender','female')->count())
<h3 class="font-semibold text-gray-600 mb-3">عمارات الإناث</h3>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    @foreach($buildings->where('gender','female') as $building)
    @include('admin.buildings._card', ['building'=>$building])
    @endforeach
</div>
@endif

@endif
@endsection
