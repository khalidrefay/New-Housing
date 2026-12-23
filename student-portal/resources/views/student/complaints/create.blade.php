@extends('layouts.student')
@section('title', 'شكوى جديدة')
@section('page-title', 'شكوى أو طلب صيانة جديد')

@section('content')
<form method="POST" action="{{ route('student.complaints.store') }}" enctype="multipart/form-data" class="card space-y-5">
    @csrf
    <p class="text-sm text-gray-600 bg-gray-50 rounded-lg px-4 py-3">الموقع: <strong>{{ $bed->room->apartment->floor->building->name }} — شقة {{ $bed->room->apartment->apartment_number }} — غرفة {{ $bed->room->room_number }}</strong></p>
    <div class="grid sm:grid-cols-2 gap-5">
        <div>
            <label for="type" class="block text-sm font-medium text-gray-700 mb-1">نوع الشكوى</label>
            <select id="type" name="type" required class="field"><option value="">اختر...</option>
                @foreach(\App\Models\Complaint::TYPES as $k => $l)<option value="{{ $k }}" @selected(old('type') === $k)>{{ $l }}</option>@endforeach
            </select>
            @error('type')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="priority" class="block text-sm font-medium text-gray-700 mb-1">الأولوية</label>
            <select id="priority" name="priority" required class="field">
                @foreach(\App\Models\Complaint::PRIORITIES as $k => $l)<option value="{{ $k }}" @selected(old('priority', 'normal') === $k)>{{ $l }}</option>@endforeach
            </select>
        </div>
    </div>
    <div>
        <label for="title" class="block text-sm font-medium text-gray-700 mb-1">العنوان</label>
        <input id="title" name="title" value="{{ old('title') }}" required maxlength="150" class="field">
        @error('title')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="body" class="block text-sm font-medium text-gray-700 mb-1">التفاصيل</label>
        <textarea id="body" name="body" rows="5" required class="field">{{ old('body') }}</textarea>
        @error('body')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="images" class="block text-sm font-medium text-gray-700 mb-1">صور (اختياري)</label>
        <input id="images" type="file" name="images[]" multiple accept="image/*" class="field">
        <p class="text-xs text-gray-400 mt-1">حتى 5 صور، كل صورة حتى 2 ميجابايت</p>
        @error('images')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        @error('images.*')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
    <div class="flex gap-3"><button class="btn">إرسال</button><a href="{{ route('student.complaints.index') }}" class="btn-light">إلغاء</a></div>
</form>
@endsection
