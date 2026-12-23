@extends('layouts.admin')
@section('title', 'الشكاوى')
@section('page-title', 'الشكاوى والصيانة')

@section('content')

{{-- فلاتر --}}
<form method="GET" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 mb-6">
    <div class="flex flex-wrap gap-4 items-end">
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">الحالة</label>
            <select name="status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                <option value="">جميع الحالات</option>
                @foreach(['open'=>'مفتوحة','in_progress'=>'قيد المعالجة','pending_feedback'=>'تنتظر التقييم','closed'=>'مغلقة','rejected'=>'مرفوضة'] as $val=>$label)
                <option value="{{ $val }}" {{ request('status')===$val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">النوع</label>
            <select name="type" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                <option value="">جميع الأنواع</option>
                @foreach(['electrical'=>'كهرباء','plumbing'=>'سباكة','cleaning'=>'نظافة','security'=>'أمن','other'=>'أخرى'] as $val=>$label)
                <option value="{{ $val }}" {{ request('type')===$val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">الأولوية</label>
            <select name="priority" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">الكل</option>
                @foreach(\App\Models\Complaint::PRIORITIES as $val => $label)<option value="{{ $val }}" @selected(request('priority') === $val)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">العمارة</label>
            <select name="building_id" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300 min-w-[160px]">
                <option value="">جميع العمارات</option>
                @foreach($buildings as $b)
                <option value="{{ $b->id }}" {{ request('building_id')==$b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white px-5 py-2 rounded-lg text-sm font-medium">فلتر</button>
    </div>
</form>

<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100">
        <h3 class="font-semibold text-gray-700">الشكاوى ({{ $complaints->total() }})</h3>
    </div>
    <div class="divide-y divide-gray-50">
        @forelse($complaints as $complaint)
        <div class="px-5 py-4 flex items-start gap-4 hover:bg-gray-50">
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 mb-1">
                    <span class="text-xs font-medium px-2 py-0.5 rounded-full
                        {{ $complaint->status === 'open' ? 'bg-red-100 text-red-700' :
                           ($complaint->status === 'in_progress' ? 'bg-yellow-100 text-yellow-700' : 'bg-green-100 text-green-700') }}">
                        {{ $complaint->status_arabic }}
                    </span>
                    <span class="text-xs bg-gray-100 text-gray-500 px-2 py-0.5 rounded-full">{{ $complaint->type_arabic }}</span>
                    @if(in_array($complaint->priority, ['high', 'urgent']))<span class="text-xs bg-red-600 text-white px-2 py-0.5 rounded-full">{{ $complaint->priority_arabic }}</span>@endif
                </div>
                <p class="font-medium text-gray-800">{{ $complaint->title }}</p>
                <p class="text-xs text-gray-400 mt-1">
                    👤 {{ $complaint->reporter->name }} —
                    🏢 {{ $complaint->building->name }} —
                    🕐 {{ $complaint->created_at->diffForHumans() }}
                </p>
            </div>
            <a href="{{ route('admin.complaints.show', $complaint) }}"
               class="shrink-0 bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 rounded-lg text-sm font-medium">
                عرض
            </a>
        </div>
        @empty
        <div class="px-5 py-16 text-center text-gray-400">
            <p class="text-4xl mb-3">🔧</p>
            <p>لا توجد شكاوى</p>
        </div>
        @endforelse
    </div>
    @if($complaints->hasPages())
    <div class="px-5 py-4 border-t border-gray-100">{{ $complaints->withQueryString()->links() }}</div>
    @endif
</div>
@endsection
