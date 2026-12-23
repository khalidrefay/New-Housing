@extends('layouts.supervisor')
@section('title', 'شكوى جديدة')
@section('page-title', 'تقديم شكوى جديدة')

@section('content')
<div class="max-w-2xl mx-auto">
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
    <form method="POST" action="{{ route('supervisor.complaints.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="space-y-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">العمارة <span class="text-red-500">*</span></label>
                <select name="building_id" required
                        class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-teal-300">
                    <option value="">اختر العمارة</option>
                    @foreach($buildings as $b)
                    <option value="{{ $b->id }}" {{ old('building_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
                @error('building_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">نوع الشكوى <span class="text-red-500">*</span></label>
                <select name="type" required
                        class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-teal-300">
                    <option value="">اختر النوع</option>
                    @foreach(['electrical'=>'كهرباء','plumbing'=>'سباكة','cleaning'=>'نظافة','security'=>'أمن','other'=>'أخرى'] as $val => $label)
                    <option value="{{ $val }}" {{ old('type') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('type')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">الأولوية</label>
                <select name="priority" class="w-full border border-gray-300 rounded-lg px-3 py-2.5">
                    @foreach(\App\Models\Complaint::PRIORITIES as $val => $label)<option value="{{ $val }}" @selected(old('priority', 'normal') === $val)>{{ $label }}</option>@endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">عنوان الشكوى <span class="text-red-500">*</span></label>
                <input type="text" name="title" value="{{ old('title') }}" required
                       placeholder="عنوان مختصر للشكوى"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-teal-300">
                @error('title')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">تفاصيل الشكوى <span class="text-red-500">*</span></label>
                <textarea name="body" rows="5" required
                          placeholder="اكتب تفاصيل الشكوى هنا..."
                          class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-teal-300 resize-none">{{ old('body') }}</textarea>
                @error('body')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">صور (اختياري)</label>
                <input type="file" name="images[]" multiple accept="image/*"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-300">
                <p class="text-xs text-gray-400 mt-1">حتى 5 صور</p>
            </div>
        </div>

        <div class="flex gap-3 mt-6">
            <button type="submit"
                    class="flex-1 bg-teal-700 hover:bg-teal-800 text-white py-2.5 rounded-lg font-medium transition-colors">
                إرسال الشكوى
            </button>
            <a href="{{ route('supervisor.complaints.index') }}"
               class="flex-1 text-center border border-gray-300 text-gray-700 py-2.5 rounded-lg hover:bg-gray-50 transition-colors">
                إلغاء
            </a>
        </div>
    </form>
</div>
</div>
@endsection
