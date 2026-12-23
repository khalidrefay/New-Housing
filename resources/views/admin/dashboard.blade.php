@extends('layouts.admin')
@section('title', 'لوحة التحكم')
@section('page-title', 'لوحة التحكم')

@section('content')

{{-- ═══ بطاقات الإحصائيات ═══ --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    @php
    $cards = [
        ['label'=>'إجمالي الطلبات',    'value'=>$stats['total_applications'],     'icon'=>'clipboard','color'=>'blue'],
        ['label'=>'ينتظرون المراجعة',  'value'=>$stats['submitted_applications'], 'icon'=>'search','color'=>'yellow'],
        ['label'=>'إيصالات منتظرة',    'value'=>$stats['pending_payments'],        'icon'=>'card','color'=>'orange'],
        ['label'=>'شكاوى مفتوحة',      'value'=>$stats['open_complaints'],         'icon'=>'wrench','color'=>'red'],
    ];
    $colorMap = [
        'blue'   => 'bg-blue-50 border-blue-200 text-blue-700',
        'yellow' => 'bg-yellow-50 border-yellow-200 text-yellow-700',
        'orange' => 'bg-orange-50 border-orange-200 text-orange-700',
        'red'    => 'bg-red-50 border-red-200 text-red-700',
    ];
    @endphp

    @foreach($cards as $card)
    <div class="bg-white rounded-xl border {{ $colorMap[$card['color']] }} p-5 shadow-sm">
        <div class="mb-3"><x-icon :name="$card['icon']" class="w-7 h-7"/></div>
        <div class="text-3xl font-bold">{{ number_format($card['value']) }}</div>
        <div class="text-sm mt-1 opacity-80">{{ $card['label'] }}</div>
    </div>
    @endforeach
</div>

{{-- ═══ الصف الثاني من البطاقات ═══ --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded-xl border border-green-200 p-5 shadow-sm">
        <div class="mb-3"><x-icon name="check" class="w-7 h-7 text-green-600"/></div>
        <div class="text-3xl font-bold text-green-700">{{ $stats['accepted_applications'] }}</div>
        <div class="text-sm text-green-600 mt-1">مقبولون</div>
    </div>
    <div class="bg-white rounded-xl border border-purple-200 p-5 shadow-sm">
        <div class="mb-3"><x-icon name="clock" class="w-7 h-7 text-purple-600"/></div>
        <div class="text-3xl font-bold text-purple-700">{{ $stats['waitlisted'] }}</div>
        <div class="text-sm text-purple-600 mt-1">قائمة انتظار</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="mb-3"><x-icon name="building" class="w-7 h-7 text-slate-600"/></div>
        <div class="text-3xl font-bold text-slate-700">{{ $stats['total_buildings'] }}</div>
        <div class="text-sm text-slate-600 mt-1">عمارات ({{ $stats['male_buildings'] }} ذكور · {{ $stats['female_buildings'] }} إناث)</div>
    </div>
    <div class="bg-white rounded-xl border border-teal-200 p-5 shadow-sm">
        <div class="mb-3"><x-icon name="card" class="w-7 h-7 text-teal-600"/></div>
        <div class="text-3xl font-bold text-teal-700">{{ $stats['confirmed_payments'] }}</div>
        <div class="text-sm text-teal-600 mt-1">مدفوعات مؤكَّدة</div>
    </div>
</div>

{{-- ═══ الجداول ═══ --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">

    {{-- آخر الطلبات --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-semibold text-gray-700"><x-icon name="clipboard" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>آخر الطلبات المُرسَلة</h3>
            <a href="{{ route('admin.applications.index') }}" class="text-sm text-blue-600 hover:underline">عرض الكل</a>
        </div>
        <div class="divide-y divide-gray-50">
            @forelse($recentApplications as $app)
            <div class="px-5 py-3 flex items-center justify-between">
                <div>
                    <p class="font-medium text-sm">{{ $app->student->name }}</p>
                    <p class="text-xs text-gray-400">{{ $app->submitted_at?->diffForHumans() }}</p>
                </div>
                <a href="{{ route('admin.applications.show', $app) }}"
                   class="text-xs bg-blue-100 text-blue-700 px-3 py-1 rounded-full hover:bg-blue-200">
                    مراجعة
                </a>
            </div>
            @empty
            <p class="text-center text-gray-400 py-6 text-sm">لا توجد طلبات جديدة</p>
            @endforelse
        </div>
    </div>

    {{-- إيصالات تنتظر التأكيد --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-semibold text-gray-700"><x-icon name="card" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>إيصالات تنتظر التأكيد</h3>
            <a href="{{ route('admin.payments.index', ['status'=>'receipt_uploaded']) }}"
               class="text-sm text-blue-600 hover:underline">عرض الكل</a>
        </div>
        <div class="divide-y divide-gray-50">
            @forelse($pendingReceipts as $payment)
            <div class="px-5 py-3 flex items-center justify-between">
                <div>
                    <p class="font-medium text-sm">{{ $payment->application->student->name }}</p>
                    <p class="text-xs text-gray-400">{{ number_format($payment->amount) }} جنيه</p>
                </div>
                <div class="flex gap-2">
                    <form action="{{ route('admin.payments.confirm', $payment) }}" method="POST">
                        @csrf
                        <button class="text-xs bg-green-100 text-green-700 px-3 py-1 rounded-full hover:bg-green-200">
                            تأكيد
                        </button>
                    </form>
                </div>
            </div>
            @empty
            <p class="text-center text-gray-400 py-6 text-sm">لا توجد إيصالات منتظرة</p>
            @endforelse
        </div>
    </div>
</div>

{{-- نسب إشغال العمارات --}}
<div class="bg-white rounded-xl shadow-sm border border-gray-200">
    <div class="px-5 py-4 border-b border-gray-100">
        <h3 class="font-semibold text-gray-700"><x-icon name="building" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>نسب إشغال العمارات</h3>
    </div>
    <div class="p-5 space-y-4">
        @forelse($buildingsOccupancy as $b)
        <div>
            <div class="flex justify-between text-sm mb-1">
                <span class="font-medium">{{ $b['name'] }} <span class="text-gray-400">({{ $b['gender'] }})</span></span>
                <span class="text-gray-600">{{ $b['occupied'] }} / {{ $b['total'] }} سرير — <span dir="ltr" class="inline-block">{{ $b['rate'] }}%</span></span>
            </div>
            <div class="w-full bg-gray-100 rounded-full h-2.5">
                <div class="h-2.5 rounded-full {{ $b['rate'] >= 90 ? 'bg-red-500' : ($b['rate'] >= 60 ? 'bg-yellow-500' : 'bg-green-500') }}"
                     style="width: {{ $b['rate'] }}%"></div>
            </div>
        </div>
        @empty
        <p class="text-center text-gray-400 py-4">لا توجد عمارات مُعَدَّة بعد</p>
        @endforelse
    </div>
</div>

@endsection
