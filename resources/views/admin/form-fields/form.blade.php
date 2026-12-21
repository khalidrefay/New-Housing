@extends('layouts.admin')
@php $editing = $field->exists; @endphp
@section('title', $editing ? 'تعديل حقل' : 'إضافة حقل')
@section('page-title', $editing ? 'تعديل حقل' : 'إضافة حقل جديد')

@section('content')
<div class="max-w-xl">
<form method="POST" action="{{ $editing ? route('admin.form-fields.update', $field) : route('admin.form-fields.store') }}"
      class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-5">
    @csrf
    @if($editing) @method('PUT') @endif

    @if($field->is_protected)
    <div class="bg-amber-50 border border-amber-200 text-amber-800 text-sm rounded-lg p-3">حقل محمي: يمكن تعديل اسم العرض فقط، أما المفتاح والنوع فثابتان.</div>
    @endif

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">اسم الحقل (يظهر للطالب) *</label>
        <input type="text" name="label" value="{{ old('label', $field->label) }}" required
               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
        @error('label')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">المفتاح (بالإنجليزية) *</label>
            <input type="text" name="name" dir="ltr" value="{{ old('name', $field->name) }}" required {{ $field->is_protected ? 'readonly' : '' }}
                   placeholder="national_id"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono focus:ring-2 focus:ring-blue-500 {{ $field->is_protected ? 'bg-gray-100' : '' }}">
            @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">النوع *</label>
            <select name="type" id="type" required {{ $field->is_protected ? 'disabled' : '' }}
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                @foreach(\App\Models\FormField::TYPES as $v => $l)
                <option value="{{ $v }}" {{ old('type', $field->type) === $v ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
            @if($field->is_protected)<input type="hidden" name="type" value="{{ $field->type }}">@endif
            @error('type')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>
    </div>

    <div id="options-box" class="hidden">
        <label class="block text-sm font-medium text-gray-700 mb-1">خيارات القائمة (كل خيار في سطر) *</label>
        <textarea name="options" rows="5" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">{{ old('options', implode("\n", $field->options ?? [])) }}</textarea>
        @error('options')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    </div>

    <div class="flex gap-6 text-sm">
        <label class="flex items-center gap-2"><input type="checkbox" name="is_required" value="1" {{ old('is_required', $field->is_required) ? 'checked' : '' }} {{ $field->is_protected ? 'disabled' : '' }}> حقل إجباري</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" {{ old('is_active', $field->is_active) ? 'checked' : '' }} {{ $field->is_protected ? 'disabled' : '' }}> فعّال</label>
    </div>

    <div class="flex gap-3">
        <button class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-6 py-2.5 rounded-lg">حفظ</button>
        <a href="{{ route('admin.form-fields.index') }}" class="border border-gray-300 text-gray-700 font-medium px-6 py-2.5 rounded-lg hover:bg-gray-50">إلغاء</a>
    </div>
</form>
</div>
<script>
const t = document.getElementById('type'), box = document.getElementById('options-box');
const sync = () => box.classList.toggle('hidden', t.value !== 'select');
t.addEventListener('change', sync); sync();
</script>
@endsection
