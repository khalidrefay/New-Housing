@extends('layouts.admin')
@php $editing = $criterion->exists; @endphp
@section('title', $editing ? 'تعديل معيار' : 'معيار جديد')
@section('page-title', $editing ? 'تعديل معيار: ' . $criterion->name : 'إضافة معيار قبول')

@section('content')
@php
    $fields    = config('housing.criteria_fields');
    $operators = config('housing.operators');
    $isCustom  = $editing && !isset($fields[$criterion->field_key]);
    $curField  = old('field_key', $isCustom ? 'custom' : ($criterion->field_key ?: 'gpa'));
    $curValue  = old('value', $criterion->value);
    $curList   = array_map('trim', explode(',', (string) $curValue));
@endphp

<div class="max-w-2xl mx-auto">
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">

    @if($errors->any())
    <div class="bg-red-50 border border-red-200 rounded-lg p-3 mb-5 text-sm text-red-700">
        @foreach($errors->all() as $e)<p>• {{ $e }}</p>@endforeach
    </div>
    @endif

    <form method="POST" id="criterion-form"
          action="{{ $editing ? route('admin.acceptance-criteria.update', $criterion) : route('admin.acceptance-criteria.store') }}">
        @csrf
        @if($editing) @method('PUT') @endif

        <div class="space-y-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">اسم المعيار <span class="text-red-500">*</span></label>
                <input type="text" name="name" required value="{{ old('name', $criterion->name) }}"
                       placeholder="مثال: أولوية للمحافظات البعيدة"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-300">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ينطبق على <span class="text-red-500">*</span></label>
                <select name="applies_to" class="w-full border border-gray-300 rounded-lg px-3 py-2.5">
                    @foreach(\App\Models\AcceptanceCriterion::APPLIES_TO as $k => $l)
                    <option value="{{ $k }}" {{ old('applies_to', $criterion->applies_to ?: 'all') === $k ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-gray-400 mt-1">مثلاً: معيار «نسبة الثانوية» للجدد فقط، و«المعدل التراكمي» للقدامى فقط.</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">الحقل المطلوب فحصه <span class="text-red-500">*</span></label>
                <select name="field_key" id="field_key" class="w-full border border-gray-300 rounded-lg px-3 py-2.5">
                    @foreach($fields as $key => $f)
                        <option value="{{ $key }}" {{ $curField === $key ? 'selected' : '' }}>{{ $f['label'] }}</option>
                    @endforeach
                    <option value="custom" {{ $curField === 'custom' ? 'selected' : '' }}>حقل مخصص (من حقول الاستمارة)...</option>
                </select>
                <div id="custom_wrap" class="mt-2 hidden">
                    <input type="text" name="custom_key" value="{{ old('custom_key', $isCustom ? $criterion->field_key : '') }}"
                           placeholder="مفتاح الحقل بالإنجليزية، مثل: siblings_count" dir="ltr"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-left">
                    <p class="text-xs text-gray-400 mt-1">يجب أن يطابق اسم الحقل في استمارة التقديم تماماً.</p>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">الشرط <span class="text-red-500">*</span></label>
                <select name="operator" id="operator" class="w-full border border-gray-300 rounded-lg px-3 py-2.5">
                    @foreach($operators as $key => $op)
                        <option value="{{ $key }}" data-types="{{ implode(',', $op['types']) }}"
                            {{ old('operator', $criterion->operator ?: 'gte') === $key ? 'selected' : '' }}>{{ $op['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div id="value_wrap">
                <label id="value_label" class="block text-sm font-medium text-gray-700 mb-1">القيمة</label>
                <input type="text" name="value" id="value_text" value="{{ $curValue }}"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-300">
                <select name="value_multi[]" id="value_multi" multiple size="8" disabled
                        class="hidden w-full border border-gray-300 rounded-lg px-3 py-2">
                    @foreach(config('housing.governorates') as $g)
                        <option value="{{ $g }}" {{ in_array($g, $curList, true) ? 'selected' : '' }}>{{ $g }}</option>
                    @endforeach
                </select>
                <p id="value_hint" class="text-xs text-gray-400 mt-1"></p>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">النقاط <span class="text-red-500">*</span></label>
                    <input type="number" name="weight" min="-100" max="100" required value="{{ old('weight', $criterion->weight ?? 10) }}"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2.5">
                    <p class="text-xs text-gray-400 mt-1">يمكن إدخال رقم سالب لخصم نقاط.</p>
                </div>
                <div class="space-y-3 pt-6">
                    <label id="mandatory_wrap" class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_mandatory" value="1" {{ old('is_mandatory', $criterion->is_mandatory) ? 'checked' : '' }}>
                        <span class="text-sm text-gray-700">شرط إلزامي (الرفض عند عدم التحقق)</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $criterion->is_active) ? 'checked' : '' }}>
                        <span class="text-sm text-gray-700">المعيار فعّال</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="flex gap-3 mt-6">
            <button type="submit" class="flex-1 bg-slate-800 hover:bg-slate-900 text-white py-2.5 rounded-lg font-medium">
                <x-icon name="tick" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>{{ $editing ? 'حفظ التعديلات' : 'إضافة المعيار' }}
            </button>
            <a href="{{ route('admin.acceptance-criteria.index') }}"
               class="flex-1 text-center border border-gray-300 text-gray-700 py-2.5 rounded-lg hover:bg-gray-50">إلغاء</a>
        </div>
    </form>
</div>
</div>

<script>
const FIELD_TYPES = @json(collect($fields)->map->type);
const fieldSel = document.getElementById('field_key');
const opSel    = document.getElementById('operator');
const valText  = document.getElementById('value_text');
const valMulti = document.getElementById('value_multi');
const valWrap  = document.getElementById('value_wrap');
const hint     = document.getElementById('value_hint');
const label    = document.getElementById('value_label');
const mandWrap = document.getElementById('mandatory_wrap');

function refresh() {
    const field = fieldSel.value;
    const type  = FIELD_TYPES[field] || 'text';
    document.getElementById('custom_wrap').classList.toggle('hidden', field !== 'custom');

    // أظهر فقط الشروط المناسبة لنوع الحقل (الحقل المخصص: كل الشروط)
    let firstOk = null;
    [...opSel.options].forEach(o => {
        const ok = field === 'custom' || o.dataset.types.split(',').includes(type);
        o.hidden = !ok; o.disabled = !ok;
        if (ok && !firstOk) firstOk = o;
    });
    if (opSel.selectedOptions[0].disabled && firstOk) opSel.value = firstOk.value;

    const op = opSel.value;
    valWrap.classList.toggle('hidden', op === 'filled');
    const useMulti = field === 'governorate' && ['in', 'not_in'].includes(op);
    valMulti.classList.toggle('hidden', !useMulti); valMulti.disabled = !useMulti;
    valText.classList.toggle('hidden', useMulti);   valText.disabled = useMulti;

    const scale = op === 'scale' || op === 'scale_inverse';
    label.textContent = scale ? 'الحد الأقصى للقيمة (يُعطى الوزن الكامل عنده)' : 'القيمة';
    hint.textContent =
        scale ? 'مثال للمعدل: 4 (أو 100). النقاط = الوزن × (قيمة الطالب ÷ الحد الأقصى).' :
        (op === 'in' || op === 'not_in') && !useMulti ? 'افصل بين القيم بفاصلة، مثل: 1,2' :
        useMulti ? 'اضغط Ctrl (أو Cmd) لاختيار أكثر من محافظة.' : '';
    mandWrap.classList.toggle('hidden', scale);
}
fieldSel.addEventListener('change', refresh);
opSel.addEventListener('change', refresh);
refresh();
</script>
@endsection
