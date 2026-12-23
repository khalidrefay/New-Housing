@extends('layouts.admin')
@section('title', 'تعديل العمارة')
@section('page-title', 'تعديل: ' . $building->name)

@section('content')
<div class="max-w-2xl mx-auto">
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
    <form method="POST" action="{{ route('admin.buildings.update', $building) }}">
        @csrf
        @method('PUT')

        <div class="space-y-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">اسم العمارة <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $building->name) }}" required
                       class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-300">
                @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">الجنس</label>
                <div class="flex gap-4">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="gender" value="male" {{ $building->gender === 'male' ? 'checked' : '' }} class="text-blue-600">
                        <span class="text-sm">ذكور</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="gender" value="female" {{ $building->gender === 'female' ? 'checked' : '' }} class="text-pink-600">
                        <span class="text-sm">إناث</span>
                    </label>
                </div>
                @error('gender')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">المشرف</label>
                <select name="supervisor_id" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-300">
                    <option value="">بدون مشرف</option>
                    @foreach($supervisors as $sup)
                    <option value="{{ $sup->id }}" {{ $building->supervisor_id == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ملاحظات</label>
                <textarea name="notes" rows="3"
                          class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-300 resize-none">{{ old('notes', $building->notes) }}</textarea>
            </div>

            <div>
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ $building->is_active ? 'checked' : '' }}
                           class="w-4 h-4 text-blue-600 rounded">
                    <span class="text-sm font-medium text-gray-700">العمارة نشطة</span>
                </label>
            </div>
        </div>

        <div class="bg-amber-50 border border-amber-200 rounded-lg p-4 mt-6">
            <p class="text-sm text-amber-700">
                <x-icon name="alert" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/><strong>ملاحظة:</strong> لا يمكن تعديل عدد الطوابق والشقق والغرف بعد الإنشاء. لإجراء تعديلات هيكلية، تواصل مع مدير النظام.
            </p>
        </div>

        <div class="flex gap-3 mt-6">
            <button type="submit"
                    class="flex-1 bg-blue-600 hover:bg-blue-700 text-white py-2.5 rounded-lg font-medium transition-colors">
                <x-icon name="tick" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>حفظ التعديلات
            </button>
            <a href="{{ route('admin.buildings.show', $building) }}"
               class="flex-1 text-center border border-gray-300 text-gray-700 py-2.5 rounded-lg hover:bg-gray-50 transition-colors">
                إلغاء
            </a>
        </div>
    </form>
</div>
</div>
@endsection
