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
            <input type="text" name="name" value="{{ old('name', $result ? $settings['name'] : '') }}" placeholder="مثال: الجولة الأولى — الطلاب الجدد والقدامى"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">نسبة الطلاب الجدد من المقاعد (%)</label>
            <input type="number" name="new_percent" id="new_percent" min="0" max="100" value="{{ old('new_percent', $settings['new_percent']) }}" placeholder="فارغ = بدون حصص"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            <p class="text-xs text-gray-500 mt-1">الباقي للقدامى: <strong id="old_pct_label">{{ $quotaOn ? 100 - $settings['new_percent'] : '—' }}</strong>%. اتركه فارغاً ليتنافس الجميع معاً.</p>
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

    {{-- ترتيب الأولويات --}}
    <div class="border-t border-gray-100 pt-5">
        <h3 class="font-semibold text-gray-700 mb-1">ترتيب الأولويات عند القبول</h3>
        <p class="text-xs text-gray-500 mb-4">رتّب المعايير: الأول يحسم، وعند التساوي ننتقل للذي يليه. يُقبل الأعلى ترتيباً حتى يكتمل عدد المقاعد، والباقي في قائمة الانتظار بنفس الترتيب.</p>
        <div class="grid md:grid-cols-2 gap-6">
            <div>
                <p class="text-sm font-medium text-gray-700 mb-2" id="title_new">ترتيب الأولويات</p>
                <div id="list_new" data-name="priority_new"></div>
            </div>
            <div id="box_old" class="hidden">
                <p class="text-sm font-medium text-gray-700 mb-2">ترتيب الطلاب القدامى</p>
                <div id="list_old" data-name="priority_old"></div>
            </div>
        </div>
        @error('priority_new')<p class="text-red-500 text-xs mt-2">{{ $message }}</p>@enderror
    </div>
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

@php
    $groups = [
        'pending_payment' => ['المقبولون (ينتظرون الدفع)', 'bg-green-50 text-green-800'],
        'waitlisted'      => ['قائمة الانتظار (بالترتيب)',   'bg-yellow-50 text-yellow-800'],
        'rejected'        => ['المرفوضون',                    'bg-red-50 text-red-800'],
    ];
    // الفصل أولاً بالجنس ثم بالحالة، حتى لا تختلط قوائم الذكور بالإناث
    $byGender = collect($result['rows'])->groupBy(fn ($r) => $r['app']->student->gender ?? 'unknown');
    $tabs = ['male' => 'ذكور', 'female' => 'إناث'];
    if ($byGender->has('unknown')) { $tabs['unknown'] = 'بدون جنس محدد'; }
    $firstTab = collect($tabs)->keys()->first(fn ($k) => $byGender->has($k)) ?? 'male';
@endphp

<form method="POST" action="{{ route('admin.applications.bulk') }}" id="result-form" class="space-y-6 mb-8">
@csrf
<input type="hidden" name="redirect_to" value="applications">

@if($applied)
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 flex flex-wrap items-center gap-3 text-sm">
    <span class="text-gray-600">تعديل يدوي على المحدد (<strong id="sel-count">0</strong>):</span>
    <select name="action" id="bulk-action" class="border border-gray-300 rounded-lg px-2 py-1.5">
        <option value="pending_payment">نقل للمقبولين</option>
        <option value="waitlisted">نقل لقائمة الانتظار</option>
        @can('applications.reject')<option value="rejected">رفض</option>@endcan
    </select>
    <input type="text" name="rejection_reason" id="bulk-reason" placeholder="سبب الرفض" class="hidden border border-gray-300 rounded-lg px-2 py-1.5 w-44">
    <button class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-1.5 rounded-lg" onclick="return confirm('تطبيق التعديل على المحدد؟')">تطبيق</button>
    <span class="flex-1"></span>
    <a href="{{ route('admin.waitlist.index') }}" class="text-blue-700 hover:underline">إدارة قائمة الانتظار</a>
    <a href="{{ route('admin.applications.index', ['status' => 'pending_payment', 'sort' => 'score']) }}" class="text-blue-700 hover:underline">كل المقبولين</a>
</div>
@endif

{{-- تبويبات الجنس --}}
<div class="flex gap-2 border-b border-gray-200">
    @foreach($tabs as $tk => $tl)
    @php $tr = $byGender->get($tk, collect()); @endphp
    <button type="button" data-tab="{{ $tk }}"
            class="tab-btn px-5 py-2.5 text-sm font-medium border-b-2 -mb-px {{ $tk === $firstTab ? 'border-slate-800 text-slate-900' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
        {{ $tl }}
        <span class="mr-2 text-xs text-gray-400">
            مقبول {{ $tr->where('status', 'pending_payment')->count() }} · انتظار {{ $tr->where('status', 'waitlisted')->count() }} · مرفوض {{ $tr->where('status', 'rejected')->count() }}
        </span>
    </button>
    @endforeach
</div>

@foreach($tabs as $tk => $tl)
@php $rowsBy = $byGender->get($tk, collect())->groupBy('status'); @endphp
<div class="tab-pane space-y-6 {{ $tk === $firstTab ? '' : 'hidden' }}" data-pane="{{ $tk }}">
    @foreach($groups as $status => [$title, $cls])
    @php $items = $rowsBy->get($status, collect()); @endphp
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between {{ $cls }}">
            <h3 class="font-semibold text-sm">{{ $title }} — {{ $tl }} ({{ $items->count() }})</h3>
        </div>
        @if($items->isEmpty())
            <p class="px-5 py-8 text-center text-gray-400 text-sm">لا يوجد</p>
        @else
        <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="bg-gray-50 border-b border-gray-200">
                @if($applied)<th class="px-4 py-3 w-8"><input type="checkbox" class="check-group"></th>@endif
                <th class="text-right px-4 py-3 font-medium text-gray-600 w-10">#</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">الطالب</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">النوع</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">النقاط</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">التفاصيل</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-50">
            @foreach($items->values() as $i => $r)
                <tr>
                    @if($applied)<td class="px-4 py-2.5"><input type="checkbox" name="ids[]" value="{{ $r['app']->id }}" class="row-check"></td>@endif
                    <td class="px-4 py-2.5 text-gray-400">{{ $status === 'waitlisted' && $r['position'] ? $r['position'] : $i + 1 }}</td>
                    <td class="px-4 py-2.5 whitespace-nowrap"><a href="{{ route('admin.applications.show', $r['app']) }}" class="font-medium text-blue-700 hover:underline">{{ $r['app']->student->name ?? '—' }}</a></td>
                    <td class="px-4 py-2.5 text-gray-600 whitespace-nowrap">{{ $kindLabel[$r['kind'] ?? 'unknown'] }}</td>
                    <td class="px-4 py-2.5 font-bold">{{ $r['score'] }}</td>
                    <td class="px-4 py-2.5 text-xs text-gray-500 min-w-[16rem] max-w-md leading-relaxed">
                        @if($r['reason']) <span class="text-red-600">{{ $r['reason'] }}</span>
                        @else {{ collect($r['breakdown'])->where('points', '!=', 0)->map(fn($b) => $b['name'] . ' (' . $b['points'] . ')')->implode(' + ') ?: '—' }} @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        @endif
    </div>
    @endforeach
</div>
@endforeach
</form>

<script>
document.querySelectorAll('.tab-btn').forEach(btn => btn.addEventListener('click', () => {
    document.querySelectorAll('.tab-btn').forEach(b => { b.classList.remove('border-slate-800', 'text-slate-900'); b.classList.add('border-transparent', 'text-gray-500'); });
    btn.classList.add('border-slate-800', 'text-slate-900'); btn.classList.remove('border-transparent', 'text-gray-500');
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.toggle('hidden', p.dataset.pane !== btn.dataset.tab));
}));

const rc = () => [...document.querySelectorAll('.row-check')];
const upd = () => { const c = document.getElementById('sel-count'); if (c) c.textContent = rc().filter(x => x.checked).length; };
document.querySelectorAll('.check-group').forEach(g => g.addEventListener('change', () => {
    g.closest('table').querySelectorAll('.row-check').forEach(c => c.checked = g.checked); upd();
}));
document.addEventListener('change', e => { if (e.target.classList.contains('row-check')) upd(); });
const ba = document.getElementById('bulk-action'), br = document.getElementById('bulk-reason');
ba?.addEventListener('change', () => { const r = ba.value === 'rejected'; br.classList.toggle('hidden', !r); br.required = r; });
document.getElementById('result-form')?.addEventListener('submit', e => { if (!rc().some(c => c.checked)) { e.preventDefault(); alert('حدّد طالباً واحداً على الأقل'); } });
</script>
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
                    · الترتيب: {{ collect($st['priority_new'] ?? ['score'])->map(fn ($k) => \Illuminate\Support\Str::before($priorities[$k] ?? $k, ' ('))->implode(' ثم ') }}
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
const PRIORITIES = @json($priorities);
const initialNew = @json($settings['priority_new']);
const initialOld = @json($settings['priority_old'] ?? $settings['priority_new']);
const pct = document.getElementById('new_percent');
const quotaOn = () => pct.value !== '';

// قائمة أولويات قابلة للترتيب (أعلى / أسفل / حذف / إضافة)
function priorityList(el, initial) {
    let items = [...initial];
    const name = el.dataset.name;
    const render = () => {
        const free = Object.keys(PRIORITIES).filter(k => !items.includes(k));
        el.innerHTML = `
            <ol class="space-y-2 mb-3">${items.map((k, i) => `
                <li class="flex items-center gap-2 bg-gray-50 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    <span class="w-5 text-gray-400 font-semibold">${i + 1}</span>
                    <span class="flex-1 text-gray-700">${PRIORITIES[k]}</span>
                    <input type="hidden" name="${name}[]" value="${k}" ${el.dataset.off ? 'disabled' : ''}>
                    <button type="button" data-act="up" data-i="${i}" class="w-6 h-6 border border-gray-300 rounded text-xs hover:bg-white ${i === 0 ? 'opacity-30' : ''}"><svg class="w-3.5 h-3.5 mx-auto" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5"/></svg></button>
                    <button type="button" data-act="down" data-i="${i}" class="w-6 h-6 border border-gray-300 rounded text-xs hover:bg-white ${i === items.length - 1 ? 'opacity-30' : ''}"><svg class="w-3.5 h-3.5 mx-auto" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg></button>
                    <button type="button" data-act="del" data-i="${i}" class="text-red-500 text-xs px-1 ${items.length === 1 ? 'hidden' : ''}">حذف</button>
                </li>`).join('')}</ol>
            ${free.length ? `<div class="flex gap-2">
                <select class="add-sel flex-1 border border-gray-300 rounded-lg px-2 py-1.5 text-sm">${free.map(k => `<option value="${k}">${PRIORITIES[k]}</option>`).join('')}</select>
                <button type="button" data-act="add" class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm hover:bg-gray-50">إضافة</button></div>` : ''}`;
    };
    el.addEventListener('click', e => {
        const b = e.target.closest('button[data-act]'); if (!b) return;
        const i = +b.dataset.i;
        if (b.dataset.act === 'up' && i > 0) [items[i - 1], items[i]] = [items[i], items[i - 1]];
        if (b.dataset.act === 'down' && i < items.length - 1) [items[i + 1], items[i]] = [items[i], items[i + 1]];
        if (b.dataset.act === 'del' && items.length > 1) items.splice(i, 1);
        if (b.dataset.act === 'add') items.push(el.querySelector('.add-sel').value);
        render();
    });
    render();
    return { render, setOff: off => { el.dataset.off = off ? '1' : ''; render(); } };
}

const listNew = priorityList(document.getElementById('list_new'), initialNew);
const listOld = priorityList(document.getElementById('list_old'), initialOld);

pct.addEventListener('input', () => {
    const on = quotaOn();
    document.getElementById('old_pct_label').textContent = on ? 100 - Math.min(100, Math.max(0, +pct.value)) : '—';
    document.getElementById('box_old').classList.toggle('hidden', !on);
    document.getElementById('title_new').textContent = on ? 'ترتيب الطلاب الجدد' : 'ترتيب الأولويات (للجميع)';
    listOld.setOff(!on);   // لا نرسل قائمة القدامى إلا مع وجود حصص
});
pct.dispatchEvent(new Event('input'));
</script>
@endsection
