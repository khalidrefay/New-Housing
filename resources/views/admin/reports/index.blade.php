@extends('layouts.admin')
@section('title', 'التقارير')
@section('page-title', 'التقارير')

@section('content')
@php $uses = $available[$key][1]; $query = array_filter(['report' => $key] + $filters); @endphp
<div class="flex gap-2 mb-6 flex-wrap">
    @foreach($available as $k => [$label])
    <a href="{{ route('admin.reports.index', ['report' => $k] + array_filter($filters)) }}" class="px-4 py-2 rounded-lg text-sm font-medium {{ $k === $key ? 'bg-slate-800 text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' }}">{{ $label }}</a>
    @endforeach
</div>

<form method="GET" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 mb-6 flex flex-wrap gap-4 items-end">
    <input type="hidden" name="report" value="{{ $key }}">
    @if(in_array('month', $uses))
    <label class="text-sm font-medium text-gray-700">الشهر <input type="month" name="month" value="{{ $filters['month'] }}" class="block mt-1 border border-gray-300 rounded-lg px-3 py-2 text-sm"></label>
    @endif
    @if(in_array('building', $uses))
    <label class="text-sm font-medium text-gray-700">العمارة
        <select name="building_id" class="block mt-1 border border-gray-300 rounded-lg px-3 py-2 text-sm"><option value="">كل العمارات</option>
            @foreach($buildings as $b)<option value="{{ $b->id }}" @selected($filters['building_id'] === $b->id)>{{ $b->branch?->name }} — {{ $b->name }} ({{ $b->gender_arabic }})</option>@endforeach
        </select></label>
    @endif
    @if(in_array('season', $uses))
    <label class="text-sm font-medium text-gray-700">الموسم
        <select name="season_id" class="block mt-1 border border-gray-300 rounded-lg px-3 py-2 text-sm"><option value="">كل المواسم</option>
            @foreach($seasons as $s)<option value="{{ $s->id }}" @selected($filters['season_id'] === $s->id)>{{ $s->name }}</option>@endforeach
        </select></label>
    @endif
    <button class="bg-slate-800 hover:bg-slate-900 text-white px-5 py-2 rounded-lg text-sm font-medium">عرض التقرير</button>
    @can('reports.export')
    @foreach(['xlsx' => 'Excel', 'pdf' => 'PDF'] as $f => $l)
    <a href="{{ route('admin.reports.export', $query + ['format' => $f]) }}" class="border border-gray-300 hover:bg-gray-50 px-5 py-2 rounded-lg text-sm font-medium">تصدير {{ $l }}</a>
    @endforeach
    @endcan
</form>

@include('reports._tables')
@endsection
