@extends('layouts.admin')
@section('title', 'المدفوعات')
@section('page-title', 'إدارة المدفوعات')

@section('content')

{{-- تبويبات الحالة --}}
<div class="flex gap-2 mb-6 flex-wrap">
    @foreach(['all'=>'الكل','receipt_uploaded'=>'بانتظار التأكيد','confirmed'=>'مؤكدة','rejected'=>'مرفوضة','processing'=>'جارية إلكترونياً','failed'=>'فاشلة'] as $val=>$label)
    <a href="{{ request()->fullUrlWithQuery(['status' => $val === 'all' ? '' : $val]) }}"
       class="px-4 py-2 rounded-lg text-sm font-medium transition-colors
              {{ (request('status','') === ($val==='all'?'':$val)) ? 'bg-slate-800 text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' }}">
        {{ $label }}
        @if($val === 'receipt_uploaded')
        <span class="bg-red-500 text-white text-xs rounded-full px-1.5 ml-1">{{ $pendingCount }}</span>
        @endif
    </a>
    @endforeach
</div>

<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-200">
                    <th class="text-right px-4 py-3 font-medium text-gray-600">الطالب</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">المبلغ</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">طريقة الدفع</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">الحالة</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">التاريخ</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">إجراء</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($payments as $payment)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3">
                        <p class="font-medium">{{ $payment->application->student->name }}</p>
                        <p class="text-xs text-gray-400">طلب #{{ $payment->application_id }}</p>
                    </td>
                    <td class="px-4 py-3 font-bold text-gray-800">{{ number_format($payment->amount) }} ج.م</td>
                    <td class="px-4 py-3">
                        <span class="text-xs px-2 py-1 rounded-full {{ $payment->method === 'manual' ? 'bg-orange-100 text-orange-700' : 'bg-blue-100 text-blue-700' }}">
                            {{ $payment->method_arabic }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <span class="text-xs font-medium px-2 py-1 rounded-full
                            {{ $payment->status === 'confirmed' ? 'bg-green-100 text-green-700' :
                               (in_array($payment->status, ['receipt_uploaded','pending','processing']) ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700') }}">
                            {{ $payment->status_arabic }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-gray-500">{{ $payment->created_at->format('j/n/Y') }}</td>
                    <td class="px-4 py-3">
                        @if($payment->status === 'receipt_uploaded' && $payment->method === 'manual')
                        <div class="flex gap-2">
                            @if($payment->receipt_path)
                            <a href="{{ route('admin.payments.receipt', $payment) }}" target="_blank"
                               class="text-xs text-gray-500 hover:underline">📄 إيصال</a>
                            @endif
                            <form method="POST" action="{{ route('admin.payments.confirm', $payment) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <button class="text-xs bg-green-100 hover:bg-green-200 text-green-700 px-2 py-1 rounded">تأكيد</button>
                            </form>
                            <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" class="inline"
                                  onsubmit="const r = prompt('سبب رفض الإيصال:'); if (!r) return false; this.rejection_reason.value = r; return true;">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="rejection_reason">
                                <button class="text-xs bg-red-100 hover:bg-red-200 text-red-700 px-2 py-1 rounded">رفض</button>
                            </form>
                        </div>
                        @elseif($payment->receipt_path)
                        <a href="{{ route('admin.payments.receipt', $payment) }}" target="_blank" class="text-xs text-gray-500 hover:underline">📄 إيصال</a>
                        @else
                        <span class="text-xs text-gray-400">{{ $payment->transaction_id ? 'مرجع ' . $payment->transaction_id : '—' }}</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-4 py-16 text-center text-gray-400">
                        <p class="text-4xl mb-3">💳</p>
                        <p>لا توجد مدفوعات</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($payments->hasPages())
    <div class="px-5 py-4 border-t border-gray-100">
        {{ $payments->withQueryString()->links() }}
    </div>
    @endif
</div>
@endsection
