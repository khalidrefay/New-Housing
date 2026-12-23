@extends('layouts.admin')
@section('title', 'مواسم التسكين')
@section('page-title', 'مواسم التسكين والرسوم')

@section('content')
<p class="bg-blue-50 border border-blue-200 rounded-xl p-4 mb-6 text-sm text-blue-800">الموسم الفعّال يحدد رسوم السكن وفترة التقديم لكل الفروع. موسم واحد فقط يكون فعّالاً.</p>
@can('seasons.manage')<a href="{{ route('admin.seasons.create') }}" class="inline-block bg-slate-800 hover:bg-slate-900 text-white px-5 py-2 rounded-lg text-sm font-medium mb-6">إضافة موسم</a>@endcan
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
    <table class="w-full text-sm">
        <thead><tr class="bg-gray-50 border-b border-gray-200">@foreach(['الموسم', 'الرسوم', 'فترة التقديم', 'الطلبات', 'الحالة', ''] as $h)<th class="text-right px-4 py-3 font-medium text-gray-600">{{ $h }}</th>@endforeach</tr></thead>
        <tbody class="divide-y divide-gray-100">
        @forelse($seasons as $s)
            <tr>
                <td class="px-4 py-3 font-medium">{{ $s->name }}</td>
                <td class="px-4 py-3">{{ number_format($s->fee_amount, 2) }} ج.م</td>
                <td class="px-4 py-3 text-gray-600">{{ $s->apply_start?->format('Y-m-d') ?? 'بلا بداية' }} — {{ $s->apply_end?->format('Y-m-d') ?? 'بلا نهاية' }}</td>
                <td class="px-4 py-3">{{ $s->applications_count }}</td>
                <td class="px-4 py-3"><x-status :color="$s->isOpen() ? 'green' : ($s->is_active ? 'yellow' : 'gray')">{{ $s->isOpen() ? 'التقديم مفتوح' : ($s->is_active ? 'فعّال — التقديم مغلق' : 'غير فعّال') }}</x-status></td>
                <td class="px-4 py-3">@can('seasons.manage')
                    <div class="flex gap-3"><a href="{{ route('admin.seasons.edit', $s) }}" class="text-blue-600 hover:underline text-xs">تعديل</a>
                    <form method="POST" action="{{ route('admin.seasons.destroy', $s) }}" onsubmit="return confirm('حذف الموسم؟')">@csrf @method('DELETE')<button class="text-xs text-red-600 hover:underline">حذف</button></form></div>
                @endcan</td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-12 text-center text-gray-400">لا توجد مواسم. أضف موسماً ليتمكن الطلاب من التقديم</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
