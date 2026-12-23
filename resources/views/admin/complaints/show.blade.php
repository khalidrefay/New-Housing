@extends('layouts.admin')
@section('title', 'تفاصيل الشكوى')
@section('page-title', 'الشكوى #' . $complaint->id)

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <div class="flex items-center gap-3 mb-4">
            <span class="text-xs font-medium px-3 py-1 rounded-full
                {{ $complaint->status === 'open' ? 'bg-red-100 text-red-700' :
                   ($complaint->status === 'in_progress' ? 'bg-yellow-100 text-yellow-700' : 'bg-green-100 text-green-700') }}">
                {{ $complaint->status_arabic }}
            </span>
            <span class="text-xs bg-gray-100 text-gray-600 px-3 py-1 rounded-full">{{ $complaint->type_arabic }}</span>
        </div>

        <h2 class="text-xl font-bold text-gray-800 mb-2">{{ $complaint->title }}</h2>
        <p class="text-gray-600 leading-relaxed mb-4">{{ $complaint->body }}</p>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 p-4 bg-gray-50 rounded-xl text-sm">
            <div><p class="text-gray-400 text-xs">المُبلِّغ</p><p class="font-medium">{{ $complaint->reporter->name }}</p></div>
            <div><p class="text-gray-400 text-xs">العمارة</p><p class="font-medium">{{ $complaint->building->name }}</p></div>
            <div><p class="text-gray-400 text-xs">تاريخ الرفع</p><p class="font-medium">{{ $complaint->created_at->format('j/n/Y') }}</p></div>
            @if($complaint->room)
            <div><p class="text-gray-400 text-xs">الغرفة</p><p class="font-medium">{{ $complaint->room->room_number }}</p></div>
            @endif
        </div>

        @if($complaint->images && count($complaint->images) > 0)
        <div class="mt-4">
            <p class="text-sm font-medium text-gray-600 mb-2"><x-icon name="photo" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>الصور</p>
            <div class="grid grid-cols-3 gap-3">
                @foreach($complaint->images as $img)
                <a href="{{ Storage::url($img) }}" target="_blank">
                    <img src="{{ Storage::url($img) }}" class="rounded-lg border object-cover h-32 w-full hover:opacity-80">
                </a>
                @endforeach
            </div>
        </div>
        @endif
    </div>

    {{-- تحديث الحالة --}}
    @can('complaints.update-status')
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <h3 class="font-semibold text-gray-700 mb-4"><x-icon name="refresh" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>تحديث الشكوى</h3>
        <form method="POST" action="{{ route('admin.complaints.update-status', $complaint) }}">
            @csrf
            @method('PATCH')
            <div class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">الحالة الجديدة</label>
                        <select name="status" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                            <option value="open" {{ $complaint->status==='open' ? 'selected' : '' }}>مفتوحة</option>
                            <option value="in_progress" {{ $complaint->status==='in_progress' ? 'selected' : '' }}>جارية</option>
                            <option value="pending_feedback" {{ $complaint->status==='pending_feedback' ? 'selected' : '' }}>تنتظر التقييم</option>
                            <option value="closed" {{ $complaint->status==='closed' ? 'selected' : '' }}>مغلقة</option>
                            <option value="rejected" {{ $complaint->status==='rejected' ? 'selected' : '' }}>مرفوضة</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">تعيين لـ</label>
                        <select name="assigned_to" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                            <option value="">غير محدد</option>
                            @foreach($supervisors as $sup)
                            <option value="{{ $sup->id }}" {{ $complaint->assigned_to == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">ملاحظة الإدارة</label>
                    <textarea name="admin_note" rows="3"
                              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300 resize-none">{{ $complaint->admin_note }}</textarea>
                </div>
                <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white px-6 py-2.5 rounded-lg text-sm font-medium">
                    حفظ التغييرات
                </button>
            </div>
        </form>
    </div>
    @endcan

    <div class="text-center">
        <a href="{{ route('admin.complaints.index') }}" class="text-blue-600 hover:underline text-sm"><x-icon name="chevron-right" class="w-3.5 h-3.5 inline-block ml-1 align-text-bottom"/>العودة للشكاوى</a>
    </div>
</div>
@endsection
