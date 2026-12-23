@extends('layouts.admin')
@section('title', 'التوزيع على الغرف')
@section('page-title', 'التوزيع على الغرف')

@section('content')
@php $applied = $applied ?? false; $input = $input ?? ['strategy' => 'college', 'include_unpaid' => false, 'gender' => 'both'];
    $genderLabel = ['male' => 'الذكور', 'female' => 'الإناث', 'both' => 'الذكور والإناث']; @endphp

{{-- حالة السعة --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
@foreach($stats as $g => $s)
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
        <h3 class="font-semibold text-gray-700 mb-3">{{ $s['label'] }}</h3>
        <div class="grid grid-cols-3 gap-3 text-center text-sm">
            <div class="bg-gray-50 rounded-lg p-3"><p class="text-xl font-bold text-gray-800">{{ $s['free_beds'] }}</p><p class="text-xs text-gray-500">أسرة فارغة</p></div>
            <div class="bg-green-50 rounded-lg p-3"><p class="text-xl font-bold text-green-700">{{ $s['to_place'] }}</p><p class="text-xs text-gray-500">دفعوا وينتظرون التسكين</p></div>
            <div class="bg-blue-50 rounded-lg p-3"><p class="text-xl font-bold text-blue-700">{{ $s['unpaid'] }}</p><p class="text-xs text-gray-500">مقبولون لم يدفعوا</p></div>
            <div class="bg-yellow-50 rounded-lg p-3"><p class="text-xl font-bold text-yellow-700">{{ $s['waitlist'] }}</p><p class="text-xs text-gray-500">قائمة الانتظار</p></div>
            <div class="bg-gray-50 rounded-lg p-3 col-span-2"><p class="text-xl font-bold text-gray-800">{{ $s['capacity'] }}</p><p class="text-xs text-gray-500">مقاعد متاحة لقبول جديد</p></div>
        </div>
    </div>
@endforeach
</div>

{{-- تصدير المُسكَّنين حالياً --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 mb-6 flex flex-wrap items-center gap-3">
    <div class="flex-1 min-w-[16rem]">
        <h3 class="font-semibold text-gray-700">تنزيل كشف المُسكَّنين (Excel)</h3>
        <p class="text-xs text-gray-500">ملف .xlsx بورقة لكل جنس: العمارة والدور والشقة والغرفة والسرير وبيانات الطالب وحالة الدفع.</p>
    </div>
    @foreach(['male' => 'ذكور', 'female' => 'إناث', 'both' => 'الاثنان'] as $gk => $gl)
    <a href="{{ route('admin.distribution.export', ['gender' => $gk]) }}" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm font-medium">{{ $gl }}</a>
    @endforeach
</div>

{{-- خيارات التوزيع --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-2">تشغيل التوزيع التلقائي</h3>
    <p class="text-sm text-gray-500 mb-4 leading-relaxed">
        يُوزَّع الطلاب الذين <strong>أكدوا الدفع</strong> حسب النقاط: الأعلى نقاطاً يأخذ المكان المتاح أولاً.
        يُطابَق جنس الطالب مع جنس العمارة تلقائياً، ويُملأ الأسرة بالترتيب (عمارة ثم دور ثم شقة ثم غرفة)،
        فيتجاور أبناء نفس المجموعة المختارة.
    </p>
    <form method="POST" action="{{ route('admin.distribution.run') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-2">وزّع على</label>
            <div class="inline-flex rounded-lg border border-gray-300 overflow-hidden text-sm">
                @foreach(['male' => 'الذكور فقط', 'female' => 'الإناث فقط', 'both' => 'الاثنان معاً'] as $gk => $gl)
                <label class="cursor-pointer">
                    <input type="radio" name="gender" value="{{ $gk }}" class="peer sr-only" {{ ($input['gender'] ?? 'both') === $gk ? 'checked' : '' }}>
                    <span class="block px-5 py-2 text-gray-600 border-l border-gray-300 last:border-l-0 peer-checked:bg-slate-800 peer-checked:text-white">{{ $gl }}</span>
                </label>
                @endforeach
            </div>
        </div>
        <div class="flex flex-wrap gap-4 items-end">
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">طريقة تجميع الطلاب</label>
                <select name="strategy" class="border border-gray-300 rounded-lg px-3 py-2 text-sm min-w-[220px]">
                    @foreach($strategies as $k => $label)
                        <option value="{{ $k }}" {{ $input['strategy'] === $k ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer pb-2">
                <input type="checkbox" name="include_unpaid" value="1" {{ $input['include_unpaid'] ? 'checked' : '' }}>
                تضمين المقبولين الذين لم يدفعوا بعد
            </label>
        </div>
        <div class="flex flex-wrap gap-3">
            <button name="mode" value="preview" class="bg-slate-100 hover:bg-slate-200 text-slate-800 px-5 py-2 rounded-lg text-sm font-medium"><x-icon name="eye" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>معاينة بدون حفظ</button>
            <button name="mode" value="apply" onclick="return confirm('سيتم تسكين الطلاب فعلياً. متابعة؟')"
                    class="bg-green-600 hover:bg-green-700 text-white px-5 py-2 rounded-lg text-sm font-medium"><x-icon name="check" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>تنفيذ التوزيع</button>
            <button formaction="{{ route('admin.distribution.export-plan') }}" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 px-5 py-2 rounded-lg text-sm font-medium" title="ينزّل خطة المعاينة بدون حفظ">تنزيل المعاينة Excel</button>
            <a href="{{ route('admin.distribution.manual') }}" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 px-5 py-2 rounded-lg text-sm font-medium"><x-icon name="edit" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>التعديل اليدوي وقائمة الانتظار</a>
        </div>
    </form>
</div>

@if($result)
<div class="{{ $applied ? 'bg-green-50 border-green-300 text-green-800' : 'bg-amber-50 border-amber-300 text-amber-800' }} border rounded-xl p-4 mb-6 text-sm font-medium">
    @if($applied)
        <x-icon name="check" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>تم تسكين {{ count($result['plan']) }} طالب ({{ $genderLabel[$input['gender'] ?? 'both'] }}).
        <a href="{{ route('admin.distribution.export', ['gender' => $input['gender'] ?? 'both']) }}" class="inline-block mr-3 bg-green-600 hover:bg-green-700 text-white px-4 py-1.5 rounded-lg text-xs font-medium">تنزيل Excel</a>
    @else
        <x-icon name="eye" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>معاينة فقط ({{ $genderLabel[$input['gender'] ?? 'both'] }}) — سيتم تسكين {{ count($result['plan']) }} طالب ولم يُحفظ شيء بعد.
    @endif
    @if($result['unplaced'] > 0) <span class="block mt-1"><x-icon name="alert" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>{{ $result['unplaced'] }} طالب لم يجدوا مكاناً متاحاً (يبقون كما هم).</span> @endif
</div>

<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead><tr class="bg-gray-50 border-b border-gray-200">
            <th class="text-right px-4 py-3 font-medium text-gray-600">الطالب</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">الجنس</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">الكلية / المستوى</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">النقاط</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">المكان</th>
        </tr></thead>
        <tbody class="divide-y divide-gray-50">
        @forelse($result['plan'] as $row)
            @php $a = $row['application']; @endphp
            <tr>
                <td class="px-4 py-3 font-medium">{{ $a->student->name }}</td>
                <td class="px-4 py-3 text-gray-500">{{ $a->student->gender === 'female' ? 'إناث' : 'ذكور' }}</td>
                <td class="px-4 py-3 text-gray-500">{{ $a->form_data['college'] ?? '—' }} / {{ $a->form_data['level'] ?? '—' }}</td>
                <td class="px-4 py-3 font-bold">{{ $a->score }}</td>
                <td class="px-4 py-3 text-gray-600">{{ $row['label'] }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-12 text-center text-gray-400">لا يوجد طلاب جاهزون للتسكين (يجب تأكيد الدفع أولاً)</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endif
@endsection
