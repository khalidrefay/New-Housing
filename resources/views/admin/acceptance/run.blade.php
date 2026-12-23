@extends('layouts.admin')
@section('title', 'جولة قبول')
@section('page-title', 'جولة قبول جديدة')

@section('content')
@php
    $applied  = $applied ?? false;
    $quotaOn  = $settings['new_percent'] !== null;
@endphp

@if($errors->any())
<div class="bg-red-50 border border-red-200 rounded-lg p-3 mb-5 text-sm text-red-700">
    @foreach($errors->all() as $e)<p>• {{ $e }}</p>@endforeach
</div>
@endif

<form method="POST" action="{{ route('admin.acceptance-criteria.run.execute') }}" id="round-form" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 mb-6 space-y-6">
    @csrf
    <p class="text-sm text-gray-600 leading-relaxed">
        حدّد إعدادات هذه الجولة (تتغير في كل مرة وتُحفظ في سجل الجولات). يُقيّم المحرك الطلبات <strong>المُرسَلة</strong> وطلبات الانتظار
        <strong>التلقائية</strong> فقط؛ القرارات اليدوية لا يغيّرها المحرك. ابدأ بـ <strong>المعاينة</strong> قبل التنفيذ.
    </p>

    @if($capacity)
    <div class="flex gap-4 text-sm">
        <span class="bg-slate-50 border border-slate-200 rounded-lg px-4 py-2">المقاعد المتاحة للذكور: <strong>{{ $capacity['male'] }}</strong></span>
        <span class="bg-slate-50 border border-slate-200 rounded-lg px-4 py-2">المقاعد المتاحة للإناث: <strong>{{ $capacity['female'] }}</strong></span>
    </div>
    @else
    <p class="text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded-lg p-3">اختر الفرع من القائمة الجانبية لتنفيذ جولة وعرض المقاعد المتاحة.</p>
    @endif

    <div class="grid md:grid-cols-3 gap-4">
        <div class="md:col-span-3">
            <label class="block text-sm font-medium text-gray-700 mb-1">اسم الجولة (اختياري)</label>
            <input type="text" name="name" value="{{ old('name', $settings['name']) }}" placeholder="مثال: الجولة الأولى — الطلاب الجدد والقدامى"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">نسبة الطلاب الجدد من المقاعد (%)</label>
            <input type="number" name="new_percent" id="new_percent" min="0" max="100" value="{{ old('new_percent', $settings['new_percent']) }}" placeholder="فارغ = بدون حصص"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            <p class="text-xs text-gray-500 mt-1">الباقي للقدامى: <strong id="old_pct_label">{{ $quotaOn ? 100 - $settings['new_percent'] : '—' }}</strong>%. اتركه فارغاً ليتنافس الجميع معاً.</p>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><span id="basis_new_label">الترتيب حسب</span></label>
            <select name="basis_new" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                @foreach($bases as $k => $l)<option value="{{ $k }}" {{ old('basis_new', $settings['basis_new']) === $k ? 'selected' : '' }}>{{ $l }}</option>@endforeach
            </select>
        </div>
        <div id="basis_old_box" class="{{ $quotaOn ? '' : 'hidden' }}">
            <label class="block text-sm font-medium text-gray-700 mb-1">ترتيب الطلاب القدامى حسب</label>
            <select name="basis_old" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">نفس ترتيب الجدد</option>
                @foreach($bases as $k => $l)<option value="{{ $k }}" {{ old('basis_old', $settings['basis_old']) === $k ? 'selected' : '' }}>{{ $l }}</option>@endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">عدد المقاعد — ذكور</label>
            <input type="number" name="seats_male" min="0" value="{{ old('seats_male', $settings['seats_male']) }}" placeholder="الكل ({{ $capacity['male'] ?? '—' }})"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">عدد المقاعد — إناث</label>
            <input type="number" name="seats_female" min="0" value="{{ old('seats_female', $settings['seats_female']) }}" placeholder="الكل ({{ $capacity['female'] ?? '—' }})"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">الحد الأدنى للنقاط (للترتيب بالنقاط)</label>
            <input type="number" step="0.01" min="0" name="min_score" value="{{ old('min_score', $settings['min_score']) }}" placeholder="بدون حد أدنى"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">مهلة الدفع بعد القبول (أيام)</label>
            <input type="number" name="payment_days" min="1" max="60" required value="{{ old('payment_days', $settings['payment_days']) }}"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <div class="md:col-span-2 flex items-end">
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="spillover" value="1" {{ old('spillover', $settings['spillover']) ? 'checked' : '' }}>
                لو نقص المتقدمون في فئة، تُمنح مقاعدها الفارغة للفئة الأخرى
            </label>
        </div>
    </div>

    @php $quotas = old('college_quotas', $settings['college_quotas'] ?? []); @endphp
    <details class="border border-gray-200 rounded-lg p-4" @if(array_filter($quotas, fn ($v) => filled($v))) open @endif>
        <summary class="text-sm font-medium text-gray-700 cursor-pointer">نسبة المقاعد لكل كلية (اختياري)</summary>
        <p class="text-xs text-gray-500 my-3">النسبة هي الحد الأقصى لنصيب الكلية من مقاعد كل جنس. الكلية بلا نسبة تنافس على الباقي. لو بقيت مقاعد شاغرة وخيار منح الفائض مفعّل، تذهب للأعلى ترتيباً.</p>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            @foreach($colleges as $c)
            <label class="text-xs text-gray-600">{{ $c }}<input type="number" name="college_quotas[{{ $c }}]" min="0" max="100" value="{{ $quotas[$c] ?? '' }}" placeholder="%" class="block mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></label>
            @endforeach
        </div>
    </details>

    <div class="flex flex-wrap gap-3 items-center">
        <button name="mode" value="preview" class="bg-slate-100 hover:bg-slate-200 text-slate-800 px-5 py-2 rounded-lg text-sm font-medium">معاينة بدون حفظ</button>
        <button name="mode" value="apply" onclick="return confirm('سيتم حفظ النتائج وتغيير حالات الطلبات. متابعة؟')"
                class="bg-green-600 hover:bg-green-700 text-white px-5 py-2 rounded-lg text-sm font-medium">تنفيذ وحفظ الجولة</button>
        <a href="{{ route('admin.acceptance-criteria.index') }}" class="text-sm text-gray-500 hover:underline">المعايير</a>
    </div>
</form>

@if($result)
@php
    $s = $result['summary'];
    $statusLabel = ['pending_payment' => 'مقبول (ينتظر الدفع)', 'waitlisted' => 'قائمة انتظار', 'rejected' => 'مرفوض', 'submitted' => 'بدون تغيير', 'draft' => '—'];
    $statusClass = ['pending_payment' => 'bg-green-100 text-green-700', 'waitlisted' => 'bg-yellow-100 text-yellow-700', 'rejected' => 'bg-red-100 text-red-700'];
    $kindLabel = ['new' => 'جديد', 'old' => 'قديم', 'unknown' => 'غير محدد'];
@endphp

<div class="{{ $applied ? 'bg-green-50 border-green-300 text-green-800' : 'bg-amber-50 border-amber-300 text-amber-800' }} border rounded-xl p-4 mb-6 text-sm font-medium">
    {{ $applied ? 'تم تنفيذ الجولة وحفظ النتائج.' : 'هذه معاينة فقط — لم يُحفظ أي تغيير.' }}
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    @foreach(['male' => 'ذكور', 'female' => 'إناث'] as $g => $label)
    @php $gs = $s[$g] ?? null; @endphp
    <div class="bg-white rounded-xl border border-gray-200 p-4 text-sm">
        <p class="font-semibold text-gray-700 mb-2">{{ $label }}</p>
        @if($gs)
        <p class="text-gray-600">المقاعد في الجولة: <strong>{{ $gs['seats'] }}</strong> من {{ $gs['capacity'] }} متاحة · المتنافسون: {{ $gs['pool'] }}</p>
        <table class="w-full mt-2 text-xs">
            <tr class="text-gray-400"><td></td><td>مقبول</td><td>انتظار</td></tr>
            @foreach(['new' => 'جدد', 'old' => 'قدامى', 'unknown' => 'غير محدد'] as $k => $kl)
            @if($gs['by_kind'][$k]['accepted'] || $gs['by_kind'][$k]['waitlisted'])
            <tr><td class="py-0.5 text-gray-600">{{ $kl }}</td><td class="text-green-700 font-semibold">{{ $gs['by_kind'][$k]['accepted'] }}</td><td class="text-yellow-700 font-semibold">{{ $gs['by_kind'][$k]['waitlisted'] }}</td></tr>
            @endif
            @endforeach
        </table>
        @else
        <p class="text-gray-400">لا توجد طلبات</p>
        @endif
    </div>
    @endforeach
    <div class="bg-white rounded-xl border border-gray-200 p-4 text-sm">
        <p class="font-semibold text-gray-700 mb-2">مرفوض</p>
        <p class="text-3xl font-bold text-red-600">{{ $s['rejected'] }}</p>
        <p class="text-xs text-gray-500 mt-1">جدد: {{ $s['rejected_kind']['new'] }} · قدامى: {{ $s['rejected_kind']['old'] }}</p>
    </div>
</div>

<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden mb-8">
    <table class="w-full text-sm">
        <thead><tr class="bg-gray-50 border-b border-gray-200">
            <th class="text-right px-4 py-3 font-medium text-gray-600">الطالب</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">النوع</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">الجنس</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">النقاط</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">النتيجة</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">التفاصيل</th>
        </tr></thead>
        <tbody class="divide-y divide-gray-50">
        @forelse($result['rows'] as $r)
            <tr>
                <td class="px-4 py-3"><a href="{{ route('admin.applications.show', $r['app']) }}" class="font-medium text-blue-700 hover:underline">{{ $r['app']->student->name ?? '—' }}</a></td>
                <td class="px-4 py-3 text-gray-600">{{ $kindLabel[$r['kind'] ?? 'unknown'] }}</td>
                <td class="px-4 py-3 text-gray-500">{{ ($r['app']->student->gender ?? null) === 'female' ? 'إناث' : 'ذكور' }}</td>
                <td class="px-4 py-3 font-bold">{{ $r['score'] }}</td>
                <td class="px-4 py-3">
                    <span class="text-xs px-2 py-1 rounded-full {{ $statusClass[$r['status']] ?? 'bg-gray-100 text-gray-600' }}">
                        {{ $statusLabel[$r['status']] ?? $r['status'] }}{{ $r['position'] ? ' #' . $r['position'] : '' }}
                    </span>
                </td>
                <td class="px-4 py-3 text-xs text-gray-500">
                    @if($r['reason']) <span class="text-red-600">{{ $r['reason'] }}</span>
                    @else {{ collect($r['breakdown'])->where('points', '!=', 0)->map(fn($b) => $b['name'] . ' (' . $b['points'] . ')')->implode(' + ') ?: '—' }} @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-12 text-center text-gray-400">لا توجد طلبات مُرسَلة أو منتظرة للتقييم</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endif

{{-- سجل الجولات --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100"><h3 class="font-semibold text-gray-700">آخر الجولات المنفَّذة</h3></div>
    <table class="w-full text-sm">
        <thead><tr class="bg-gray-50 border-b border-gray-200">
            <th class="text-right px-4 py-3 font-medium text-gray-600">الجولة</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">الإعدادات</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">النتيجة</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">بواسطة</th>
        </tr></thead>
        <tbody class="divide-y divide-gray-50">
        @forelse($rounds as $rd)
            @php $st = $rd->settings; $sm = $rd->summary; @endphp
            <tr>
                <td class="px-4 py-3"><p class="font-medium text-gray-800">{{ $rd->name }}</p><p class="text-xs text-gray-400">{{ $rd->created_at->format('Y-m-d H:i') }}</p></td>
                <td class="px-4 py-3 text-xs text-gray-600">
                    {{ isset($st['new_percent']) && $st['new_percent'] !== null ? 'جدد ' . $st['new_percent'] . '% / قدامى ' . (100 - $st['new_percent']) . '%' : 'بدون حصص' }}
                    · {{ $bases[$st['basis_new'] ?? 'score'] ?? '' }}
                    @if(!empty($st['college_quotas'])) · {{ collect($st['college_quotas'])->map(fn ($p, $c) => $c . ' ' . $p . '%')->implode('، ') }} @endif
                    @if(!empty($st['min_score'])) · حد أدنى {{ $st['min_score'] }} @endif
                </td>
                <td class="px-4 py-3 text-xs text-gray-600">
                    مقبول {{ ($sm['male']['accepted'] ?? 0) + ($sm['female']['accepted'] ?? 0) }} ·
                    انتظار {{ ($sm['male']['waitlisted'] ?? 0) + ($sm['female']['waitlisted'] ?? 0) }} ·
                    مرفوض {{ $sm['rejected'] ?? 0 }}
                </td>
                <td class="px-4 py-3 text-xs text-gray-500">{{ $rd->creator?->name ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">لا توجد جولات منفَّذة بعد</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<script>
const pct = document.getElementById('new_percent');
pct.addEventListener('input', () => {
    const on = pct.value !== '';
    document.getElementById('basis_old_box').classList.toggle('hidden', !on);
    document.getElementById('old_pct_label').textContent = on ? 100 - Math.min(100, Math.max(0, +pct.value)) : '—';
    document.getElementById('basis_new_label').textContent = on ? 'ترتيب الطلاب الجدد حسب' : 'الترتيب حسب';
});
pct.dispatchEvent(new Event('input'));
</script>
@endsection
