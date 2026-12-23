@extends('layouts.student')
@section('title', 'طلب السكن')
@section('page-title', 'طلب السكن')

@section('content')
@php $data = $application?->form_data ?? []; @endphp

@if(!$application && !$editable)
<div class="card text-sm text-gray-600">باب التقديم مغلق حالياً. سيظهر النموذج هنا عند فتح موسم جديد.</div>
@else

@if($application?->status === 'draft' && $application->reviewed_at)
<div class="bg-amber-50 border border-amber-300 rounded-xl p-4 text-amber-900 text-sm">أعادت الإدارة فتح طلبك للتعديل.{{ $application->rejection_reason ? ' الملاحظة: ' . $application->rejection_reason : '' }}</div>
@elseif(!$editable)
<div class="bg-blue-50 border border-blue-200 rounded-xl p-4 text-blue-900 text-sm">حالة الطلب: <strong>{{ $application->status_arabic }}</strong>. لا يمكن تعديل الطلب بعد إرساله إلا بموافقة إدارة السكن.</div>
@endif

@if($errors->any())
<div class="bg-red-50 border border-red-300 rounded-xl p-4 text-red-800 text-sm">لم يُحفظ الطلب. راجع الحقول المحددة بالأحمر.</div>
@endif

<form method="POST" action="{{ route('student.application.save') }}" enctype="multipart/form-data" class="card" novalidate>
    @csrf
    <fieldset @disabled(!$editable) class="space-y-6">
        <div class="grid sm:grid-cols-2 gap-5">
            <div><span class="block text-sm font-medium text-gray-700 mb-1">الاسم الرباعي</span><p class="field !bg-gray-50 text-gray-600">{{ auth()->user()->name }}</p></div>
            <div><span class="block text-sm font-medium text-gray-700 mb-1">البريد الجامعي</span><p class="field !bg-gray-50 text-gray-600 text-left" dir="ltr">{{ auth()->user()->email }}</p></div>

            <div>
                <label for="applicant_type" class="block text-sm font-medium text-gray-700 mb-1">نوع الطالب <span class="text-red-500">*</span></label>
                @if($returning)
                <input type="hidden" name="applicant_type" value="old"><p class="field !bg-gray-50 text-gray-600">قديم (سبق لك السكن)</p>
                @else
                <select id="applicant_type" name="applicant_type" class="field">
                    <option value="">اختر...</option>
                    @foreach(['new' => 'جديد — لم يسبق لي السكن', 'old' => 'قديم — سبق لي السكن'] as $k => $l)
                    <option value="{{ $k }}" @selected(old('applicant_type', $application?->applicant_type) === $k)>{{ $l }}</option>
                    @endforeach
                </select>
                @endif
                @error('applicant_type')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            @foreach($fields as $f)
            @php
                $id    = "f_{$f->name}";
                $value = old("form.{$f->name}", $data[$f->name] ?? ($f->name === 'phone' ? auth()->user()->phone : null));
                $bad   = $errors->has("form.{$f->name}") ? 'border-red-400' : '';
            @endphp
            <div class="{{ $f->type === 'textarea' ? 'sm:col-span-2' : '' }}">
                @if($f->type === 'checkbox')
                <label class="flex items-center gap-2 text-sm text-gray-700 sm:pt-8 cursor-pointer">
                    <input type="checkbox" name="form[{{ $f->name }}]" value="1" class="w-4 h-4" @checked($value)> {{ $f->label }}@if($f->is_required) <span class="text-red-500">*</span>@endif
                </label>
                @else
                <label for="{{ $id }}" class="block text-sm font-medium text-gray-700 mb-1">{{ $f->label }}@if($f->is_required) <span class="text-red-500">*</span>@endif</label>
                @if($f->type === 'select')
                <select id="{{ $id }}" name="form[{{ $f->name }}]" class="field {{ $bad }}">
                    <option value="">اختر...</option>
                    @foreach($f->options ?? [] as $o)<option value="{{ $o }}" @selected((string) $value === (string) $o)>{{ $o }}</option>@endforeach
                </select>
                @elseif($f->type === 'textarea')
                <textarea id="{{ $id }}" name="form[{{ $f->name }}]" rows="3" class="field {{ $bad }}">{{ $value }}</textarea>
                @elseif($f->type === 'file')
                @if(!empty($data[$f->name]))<p class="text-xs text-green-700 mb-1">✓ تم رفع ملف. اختر ملفاً جديداً لاستبداله.</p>@endif
                <input id="{{ $id }}" type="file" name="form[{{ $f->name }}]" accept=".pdf,.jpg,.jpeg,.png" class="field {{ $bad }}">
                <p class="text-xs text-gray-400 mt-1">PDF أو صورة، حتى 5 ميجابايت</p>
                @else
                <input id="{{ $id }}" type="{{ $f->type }}" name="form[{{ $f->name }}]" value="{{ $value }}" class="field {{ $bad }}"
                       @if($f->type === 'number') step="any" @endif
                       @if($f->name === 'national_id') inputmode="numeric" maxlength="14" @elseif($f->name === 'phone') maxlength="11" @endif>
                @endif
                @endif
                @error("form.{$f->name}")<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            @endforeach
        </div>

        @if($editable)
        <div class="border-t border-gray-100 pt-5 flex flex-wrap gap-3">
            <button name="action" value="submit" class="btn" onclick="return confirm('لن تتمكن من تعديل الطلب بعد إرساله. هل تريد الإرسال؟')">إرسال الطلب</button>
            <button name="action" value="draft" class="btn-light">حفظ كمسودة</button>
        </div>
        @endif
    </fieldset>
</form>
@endif
@endsection
