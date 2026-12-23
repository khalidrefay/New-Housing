@extends('layouts.admin')
@section('title', 'تفاصيل الطلب')
@section('page-title', 'طلب #' . $application->id)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    {{-- معلومات الطالب والطلب --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <h3 class="font-semibold text-gray-700 mb-4">👤 بيانات الطالب</h3>
            <div class="space-y-3 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-500">الاسم</span>
                    <span class="font-medium">{{ $application->student->name }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">البريد</span>
                    <span class="font-medium">{{ $application->student->email }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">الهاتف</span>
                    <span class="font-medium">{{ $application->student->phone ?? '—' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">الجنس</span>
                    <span class="font-medium">{{ $application->student->gender_arabic }}</span>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <h3 class="font-semibold text-gray-700 mb-4">📋 بيانات الطلب</h3>
            <div class="space-y-3 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-500">الحالة</span>
                    <span class="font-medium px-2 py-0.5 rounded-full text-xs
                        {{ $application->status_color === 'green' ? 'bg-green-100 text-green-700' :
                           ($application->status_color === 'yellow' ? 'bg-yellow-100 text-yellow-700' :
                           ($application->status_color === 'red' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-600')) }}">
                        {{ $application->status_arabic }}
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">الدرجة</span>
                    <span class="font-bold text-lg {{ ($application->score ?? 0) >= 70 ? 'text-green-600' : 'text-yellow-600' }}">
                        {{ $application->score ?? '—' }}
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">تاريخ التقديم</span>
                    <span class="font-medium">{{ $application->submitted_at?->format('j/n/Y H:i') ?? '—' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">نوع الطالب</span>
                    <span class="font-medium">{{ $application->kind_arabic }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">مصدر القرار</span>
                    <span class="font-medium">{{ $application->isManual() ? 'يدوي (لا يغيّره المحرك)' : 'تلقائي' }}</span>
                </div>
                @if($application->payment_due_at && $application->status === 'pending_payment')
                <div class="flex justify-between">
                    <span class="text-gray-500">آخر موعد للدفع</span>
                    <span class="font-medium {{ $application->payment_due_at->isPast() ? 'text-red-600' : '' }}">{{ $application->payment_due_at->format('Y-m-d') }}</span>
                </div>
                @endif
                @if($application->waitlist_position)
                <div class="flex justify-between">
                    <span class="text-gray-500">ترتيب الانتظار</span>
                    <span class="font-medium text-orange-600">#{{ $application->waitlist_position }}</span>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- بيانات الاستمارة --}}
    @if($application->form_data && count($application->form_data) > 0)
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <h3 class="font-semibold text-gray-700 mb-4">📝 بيانات الاستمارة</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($application->form_data as $key => $value)
            <div class="bg-gray-50 rounded-lg p-3">
                <p class="text-xs text-gray-400 mb-1">{{ $fields[$key]->label ?? $key }}</p>
                <p class="text-sm font-medium text-gray-800">
                    @if(($fields[$key]->type ?? null) === 'file' && $value)
                    <a href="{{ route('admin.applications.file', [$application, $key]) }}" target="_blank" class="text-blue-600 hover:underline">عرض الملف</a>
                    @else
                    {{ is_array($value) ? implode('، ', $value) : ($value ?? '—') }}
                    @endif
                </p>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- بيانات الدفع --}}
    @if($application->payment)
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <h3 class="font-semibold text-gray-700 mb-4">💳 بيانات الدفع</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm mb-4">
            <div class="bg-gray-50 p-3 rounded-lg">
                <p class="text-xs text-gray-400 mb-1">المبلغ</p>
                <p class="font-bold text-gray-800">{{ number_format($application->payment->amount) }} ج.م</p>
            </div>
            <div class="bg-gray-50 p-3 rounded-lg">
                <p class="text-xs text-gray-400 mb-1">طريقة الدفع</p>
                <p class="font-medium">{{ $application->payment->method_arabic }}</p>
            </div>
            <div class="bg-gray-50 p-3 rounded-lg">
                <p class="text-xs text-gray-400 mb-1">الحالة</p>
                <p class="font-medium">{{ $application->payment->status_arabic }}</p>
            </div>
            <div class="bg-gray-50 p-3 rounded-lg">
                <p class="text-xs text-gray-400 mb-1">تاريخ الدفع</p>
                <p class="font-medium">{{ $application->payment->created_at->format('j/n/Y') }}</p>
            </div>
        </div>
        @if($application->payment->receipt_path)
        <div>
            <p class="text-sm font-medium text-gray-600 mb-2">الإيصال المرفق:</p>
            <a href="{{ route('admin.payments.receipt', $application->payment) }}" target="_blank"
               class="inline-flex items-center gap-2 text-blue-600 hover:underline text-sm">
                📄 عرض الإيصال
            </a>
        </div>
        @endif
    </div>
    @endif

    @if($application->payments->count() > 1)
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 text-sm">
        <h3 class="font-semibold text-gray-700 mb-3">كل محاولات الدفع</h3>
        @foreach($application->payments as $p)
        <p class="py-2 border-t border-gray-100 text-gray-600">{{ $p->created_at->format('Y-m-d H:i') }} — {{ $p->method_arabic }} — {{ $p->status_arabic }}{{ $p->rejection_reason ? ' — ' . $p->rejection_reason : '' }}{{ $p->transaction_id ? ' — مرجع ' . $p->transaction_id : '' }}</p>
        @endforeach
    </div>
    @endif

    {{-- تحديث الحالة (متاح في أي مرحلة، ويُوسَم "يدوي" فلا يغيّره المحرك) --}}
    @can('applications.review')
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <h3 class="font-semibold text-gray-700 mb-1">قرار يدوي على الطلب</h3>
        <p class="text-xs text-gray-500 mb-4">القرار اليدوي لا يُعاد تقييمه عند تشغيل محرك القبول لاحقاً. اختر «إعادة للمراجعة» ليعود تحت تحكم المحرك.</p>
        <form method="POST" action="{{ route('admin.applications.update-status', $application) }}">
            @csrf
            @method('PATCH')
            <div class="space-y-4">
                <div class="flex flex-wrap gap-3">
                    @foreach(['pending_payment' => 'قبول (ينتظر الدفع)', 'waitlisted' => 'قائمة انتظار', 'rejected' => 'رفض', 'submitted' => 'إعادة للمراجعة', 'draft' => 'فتح للطالب ليعدّله'] as $status => $label)
                    @continue($status === 'rejected' && !auth()->user()->can('applications.reject'))
                    <label class="cursor-pointer">
                        <input type="radio" name="status" value="{{ $status }}" class="peer sr-only status-btn" required>
                        <span class="inline-block px-5 py-2.5 rounded-lg border-2 border-gray-200 text-sm font-medium text-gray-500 transition-all hover:border-gray-300
                                     peer-checked:border-slate-800 peer-checked:bg-slate-50 peer-checked:text-slate-900">{{ $label }}</span>
                    </label>
                    @endforeach
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">نوع الطالب</label>
                        <select name="applicant_type" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                            <option value="">بدون تغيير ({{ $application->kind_arabic }})</option>
                            <option value="new">جديد</option>
                            <option value="old">قديم</option>
                            <option value="none">غير محدد</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">مهلة الدفع عند القبول (أيام)</label>
                        <input type="number" name="payment_days" min="1" max="60" placeholder="{{ config('housing.payment_days') }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <textarea name="rejection_reason" rows="2" placeholder="سبب الرفض (مطلوب عند الرفض)، أو ملاحظة للطالب عند فتح الطلب للتعديل"
                              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300 resize-none"></textarea>
                </div>
                <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white px-6 py-2.5 rounded-lg text-sm font-medium">تأكيد القرار</button>
            </div>
        </form>
    </div>
    @endcan
    <div class="text-center">
        <a href="{{ route('admin.applications.index') }}" class="text-blue-600 hover:underline text-sm">
            ← العودة لقائمة الطلبات
        </a>
    </div>
</div>


@endsection
