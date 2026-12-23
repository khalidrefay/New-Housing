@extends('layouts.admin')
@section('title', 'معايير القبول')
@section('page-title', 'معايير القبول')

@section('content')

<div class="bg-blue-50 border border-blue-200 rounded-xl p-4 mb-6 text-sm text-blue-800 leading-relaxed">
    <p class="font-semibold mb-1">كيف تعمل المعايير؟</p>
    <p>كل معيار فعّال يمنح الطالب <strong>نقاطاً</strong> إذا تحقق شرطه. تُجمع النقاط ويُرتَّب الطلاب تنازلياً ويُقبل الأعلى حتى تمتلئ المقاعد، والباقون يدخلون قائمة الانتظار.</p>
    <p class="mt-1">المعيار <strong>الإلزامي</strong> لا يمنح نقاطاً بل هو شرط: من لا يحققه يُرفض مباشرة (مثل: المستوى الدراسي 1 و2 فقط).</p>
</div>

<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
    <a href="{{ route('admin.acceptance-criteria.create') }}"
       class="bg-slate-800 hover:bg-slate-900 text-white px-5 py-2 rounded-lg text-sm font-medium"><x-icon name="plus" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>معيار جديد</a>
    <a href="{{ route('admin.acceptance-criteria.run') }}"
       class="bg-green-600 hover:bg-green-700 text-white px-5 py-2 rounded-lg text-sm font-medium"><x-icon name="play" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>تشغيل محرك القبول</a>
</div>

<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-gray-50 border-b border-gray-200">
                <th class="text-right px-4 py-3 font-medium text-gray-600">المعيار</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">الحقل</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">الشرط</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">النقاط</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">ينطبق على</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">النوع</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">الحالة</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">إجراء</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($criteria as $c)
            <tr class="{{ $c->is_active ? '' : 'opacity-50' }}">
                <td class="px-4 py-3 font-medium text-gray-800">{{ $c->name }}</td>
                <td class="px-4 py-3 text-gray-600">{{ $c->field_label }}</td>
                <td class="px-4 py-3 text-gray-600">
                    {{ $c->operator_label }}
                    @if($c->operator !== 'filled')
                        <span class="font-semibold text-gray-800">{{ str_replace(',', '، ', $c->value) }}</span>
                    @endif
                </td>
                <td class="px-4 py-3 font-bold {{ $c->weight < 0 ? 'text-red-600' : 'text-blue-700' }}">
                    {{ $c->is_mandatory ? '—' : ($c->weight > 0 ? '+' : '') . $c->weight }}
                </td>
                <td class="px-4 py-3 text-gray-600 text-xs">{{ \App\Models\AcceptanceCriterion::APPLIES_TO[$c->applies_to] ?? 'الجميع' }}</td>
                <td class="px-4 py-3">
                    @if($c->is_mandatory)
                        <span class="text-xs px-2 py-1 rounded-full bg-red-100 text-red-700">شرط إلزامي</span>
                    @else
                        <span class="text-xs px-2 py-1 rounded-full bg-blue-100 text-blue-700">نقاط</span>
                    @endif
                </td>
                <td class="px-4 py-3">
                    <span class="text-xs px-2 py-1 rounded-full {{ $c->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                        {{ $c->is_active ? 'فعّال' : 'معطّل' }}
                    </span>
                </td>
                <td class="px-4 py-3">
                    <div class="flex gap-3 items-center">
                        <a href="{{ route('admin.acceptance-criteria.edit', $c) }}" class="text-xs text-blue-600 hover:underline">تعديل</a>
                        <form method="POST" action="{{ route('admin.acceptance-criteria.toggle', $c) }}">
                            @csrf @method('PATCH')
                            <button class="text-xs text-orange-600 hover:underline">{{ $c->is_active ? 'تعطيل' : 'تفعيل' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.acceptance-criteria.destroy', $c) }}"
                              onsubmit="return confirm('حذف هذا المعيار نهائياً؟')">
                            @csrf @method('DELETE')
                            <button class="text-xs text-red-600 hover:underline">حذف</button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="7" class="px-4 py-16 text-center text-gray-400">
                <x-icon name="scale" class="w-10 h-10 mx-auto mb-3 text-gray-300"/><p>لم تُضَف معايير بعد</p>
            </td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
