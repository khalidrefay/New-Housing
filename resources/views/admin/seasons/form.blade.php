@extends('layouts.admin')
@section('title', 'موسم التسكين')
@section('page-title', $season->exists ? 'تعديل: ' . $season->name : 'إضافة موسم')

@section('content')
@php $cls = 'w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm'; @endphp
<form method="POST" action="{{ $season->exists ? route('admin.seasons.update', $season) : route('admin.seasons.store') }}" class="max-w-2xl bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-5">
    @csrf @if($season->exists) @method('PUT') @endif
    <div class="grid sm:grid-cols-2 gap-5">
        @foreach([
            ['name', 'اسم الموسم', 'text', $season->name, 'مثال: 2026/2027'], ['year', 'السنة', 'number', $season->year, ''],
            ['fee_amount', 'رسوم السكن (ج.م)', 'number', $season->fee_amount, ''], null,
            ['apply_start', 'بداية التقديم', 'date', $season->apply_start?->format('Y-m-d'), ''], ['apply_end', 'نهاية التقديم', 'date', $season->apply_end?->format('Y-m-d'), ''],
        ] as $f)
        @if($f)
        <div>
            <label for="{{ $f[0] }}" class="block text-sm font-medium text-gray-700 mb-1">{{ $f[1] }}</label>
            <input id="{{ $f[0] }}" type="{{ $f[2] }}" name="{{ $f[0] }}" value="{{ old($f[0], $f[3]) }}" placeholder="{{ $f[4] }}" @if($f[0] === 'fee_amount') step="0.01" @endif class="{{ $cls }}">
            @error($f[0])<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>
        @else <div class="hidden sm:block"></div> @endif
        @endforeach
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $season->is_active))> الموسم الفعّال (يُعطّل أي موسم آخر)</label>
    <p class="text-xs text-gray-500">تغيير الرسوم يسري على كل من لم يدفع بعد في هذا الموسم.</p>
    <div class="flex gap-3"><button class="bg-slate-800 hover:bg-slate-900 text-white px-6 py-2.5 rounded-lg text-sm font-medium">حفظ</button><a href="{{ route('admin.seasons.index') }}" class="border border-gray-300 px-6 py-2.5 rounded-lg text-sm hover:bg-gray-50">إلغاء</a></div>
</form>
@endsection
