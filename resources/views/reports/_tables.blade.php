{{-- عرض جداول تقرير ReportService على الشاشة --}}
@foreach($report['tables'] as $table)
<div class="bg-white rounded-xl border border-gray-200 shadow-sm mb-6 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 flex justify-between">
        <h3 class="font-semibold text-gray-700">{{ $table['heading'] }}</h3>
        <span class="text-xs text-gray-400">{{ count($table['rows']) }} صف</span>
    </div>
    <div class="overflow-x-auto max-h-[32rem]">
        <table class="w-full text-sm">
            <thead><tr class="bg-gray-50 border-b border-gray-200">
                @foreach($table['columns'] as $c)<th class="text-right px-4 py-3 font-medium text-gray-600 whitespace-nowrap">{{ $c }}</th>@endforeach
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse($table['rows'] as $row)
                <tr>@foreach($row as $cell)<td class="px-4 py-2.5 text-gray-700">{{ $cell }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($table['columns']) }}" class="px-4 py-10 text-center text-gray-400">لا توجد بيانات</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endforeach
