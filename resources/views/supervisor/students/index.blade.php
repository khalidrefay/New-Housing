@extends('layouts.supervisor')
@section('title', 'الطلاب')
@section('page-title', 'طلاب عماراتي')

@section('content')
<form method="GET" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 mb-6 flex flex-wrap gap-3">
    <select name="building_id" aria-label="العمارة" class="border border-gray-300 rounded-lg px-3 py-2 text-sm"><option value="">كل عماراتي</option>@foreach($buildings as $b)<option value="{{ $b->id }}" @selected(request('building_id') == $b->id)>{{ $b->name }}</option>@endforeach</select>
    <input name="search" value="{{ request('search') }}" placeholder="اسم الطالب" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
    <button class="bg-teal-700 hover:bg-teal-800 text-white px-5 py-2 rounded-lg text-sm font-medium">بحث</button>
</form>
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
    <table class="w-full text-sm">
        <thead><tr class="bg-gray-50 border-b border-gray-200">@foreach(['الطالب', 'العمارة', 'الشقة', 'الغرفة', 'السرير', 'الكلية', 'المستوى', 'الهاتف'] as $h)<th class="text-right px-4 py-3 font-medium text-gray-600">{{ $h }}</th>@endforeach</tr></thead>
        <tbody class="divide-y divide-gray-100">
        @forelse($beds as $bed)
            @php $form = $bed->student->latestApplication?->form_data ?? []; @endphp
            <tr>
                <td class="px-4 py-3 font-medium">{{ $bed->student->name }}</td>
                <td class="px-4 py-3">{{ $bed->room->apartment->floor->building->name }}</td>
                <td class="px-4 py-3">{{ $bed->room->apartment->apartment_number }}</td>
                <td class="px-4 py-3">{{ $bed->room->room_number }}</td>
                <td class="px-4 py-3">{{ $bed->bed_number }}</td>
                <td class="px-4 py-3">{{ $form['college'] ?? '—' }}</td>
                <td class="px-4 py-3">{{ $form['level'] ?? '—' }}</td>
                <td class="px-4 py-3" dir="ltr">{{ $bed->student->phone ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="px-4 py-12 text-center text-gray-400">لا يوجد طلاب</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
