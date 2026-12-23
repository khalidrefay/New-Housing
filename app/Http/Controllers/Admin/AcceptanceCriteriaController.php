<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcceptanceCriterion;
use App\Models\AdmissionRound;
use App\Services\AcceptanceEngine;
use App\Services\DistributionService;
use App\Support\BranchContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AcceptanceCriteriaController extends Controller
{
    public function index()
    {
        $criteria = AcceptanceCriterion::orderByDesc('is_active')->orderByDesc('is_mandatory')->orderByDesc('weight')->get();
        return view('admin.acceptance.index', compact('criteria'));
    }

    public function create()
    {
        return view('admin.acceptance.form', ['criterion' => new AcceptanceCriterion(['is_active' => true, 'weight' => 10, 'applies_to' => 'all'])]);
    }

    public function store(Request $request)
    {
        AcceptanceCriterion::create($this->validated($request));
        return redirect()->route('admin.acceptance-criteria.index')->with('success', 'تمت إضافة المعيار');
    }

    public function edit(AcceptanceCriterion $criterion)
    {
        return view('admin.acceptance.form', compact('criterion'));
    }

    public function update(Request $request, AcceptanceCriterion $criterion)
    {
        $criterion->update($this->validated($request));
        return redirect()->route('admin.acceptance-criteria.index')->with('success', 'تم تحديث المعيار');
    }

    public function destroy(AcceptanceCriterion $criterion)
    {
        $criterion->delete();
        return back()->with('success', 'تم حذف المعيار');
    }

    public function toggle(AcceptanceCriterion $criterion)
    {
        $criterion->update(['is_active' => !$criterion->is_active]);
        return back()->with('success', $criterion->is_active ? 'تم تفعيل المعيار' : 'تم تعطيل المعيار');
    }

    // ── تشغيل محرك القبول ───────────────────────────────────────────
    public function run(DistributionService $distribution)
    {
        return view('admin.acceptance.run', $this->runViewData($distribution, null, false));
    }

    public function execute(Request $request, AcceptanceEngine $engine, DistributionService $distribution)
    {
        $data = $request->validate([
            'mode'         => 'required|in:preview,apply',
            'name'         => 'nullable|string|max:100',
            'min_score'    => 'nullable|numeric|min:0',
            'new_percent'  => 'nullable|integer|between:0,100',
            'basis_new'    => ['required', Rule::in(array_keys(AcceptanceEngine::BASES))],
            'basis_old'    => ['nullable', Rule::in(array_keys(AcceptanceEngine::BASES))],
            'seats_male'   => 'nullable|integer|min:0',
            'seats_female' => 'nullable|integer|min:0',
            'payment_days' => 'required|integer|min:1|max:60',
            'college_quotas'   => 'nullable|array',
            'college_quotas.*' => 'nullable|integer|between:0,100',
        ]);
        if (array_sum($data['college_quotas'] ?? []) > 100) {
            throw ValidationException::withMessages(['college_quotas' => 'مجموع نسب الكليات يتجاوز 100%']);
        }
        $data['spillover'] = $request->boolean('spillover');

        $apply  = $data['mode'] === 'apply';
        $result = $engine->run($apply, $data, auth()->id());

        return view('admin.acceptance.run', $this->runViewData($distribution, $result, $apply));
    }

    private function runViewData(DistributionService $distribution, ?array $result, bool $applied): array
    {
        $branchSelected = BranchContext::id() !== null;
        $last = $branchSelected ? AdmissionRound::latest('id')->first() : null;

        return [
            'result'   => $result,
            'applied'  => $applied,
            // آخر إعدادات استُخدمت (أو الافتراضية) لتسهيل التعديل عليها في كل جولة
            'settings' => $result['settings'] ?? AcceptanceEngine::normalize($last?->settings ?? []),
            'capacity' => $branchSelected ? [
                'male'   => $distribution->capacity('male'),
                'female' => $distribution->capacity('female'),
            ] : null,
            'rounds'   => AdmissionRound::with('creator')->latest('id')->limit(10)->get(),
            'bases'    => AcceptanceEngine::BASES,
            'colleges' => \App\Models\FormField::where('name', 'college')->first()?->options ?: config('housing.colleges'),
        ];
    }

    // ── مساعدات ─────────────────────────────────────────────────────
    private function validated(Request $request): array
    {
        $operators = array_keys(config('housing.operators'));
        $fieldKeys = array_keys(config('housing.criteria_fields'));

        $request->validate([
            'name'         => 'required|string|max:100',
            'field_key'    => ['required', Rule::in([...$fieldKeys, 'custom'])],
            'custom_key'   => 'required_if:field_key,custom|nullable|string|max:60|regex:/^[A-Za-z0-9_]+$/',
            'operator'     => ['required', Rule::in($operators)],
            'applies_to'   => ['nullable', Rule::in(array_keys(AcceptanceCriterion::APPLIES_TO))],
            'weight'       => 'required|integer|between:-100,100',
            'value'        => 'nullable|string|max:500',
            'value_multi'  => 'nullable|array',
            'value_multi.*'=> 'string|max:100',
        ], [
            'custom_key.regex' => 'المفتاح المخصص بحروف إنجليزية وأرقام و _ فقط (نفس اسم حقل النموذج)',
        ]);

        $operator = $request->operator;
        $value = $request->filled('value_multi')
            ? implode(',', array_map('trim', (array) $request->value_multi))
            : trim((string) $request->value);

        if ($operator !== 'filled' && $value === '') {
            throw ValidationException::withMessages(['value' => 'القيمة مطلوبة لهذا النوع من المعايير']);
        }
        if (in_array($operator, ['gte', 'lte', 'scale', 'scale_inverse'], true) && !is_numeric($value)) {
            throw ValidationException::withMessages(['value' => 'القيمة يجب أن تكون رقماً']);
        }
        if (in_array($operator, ['scale', 'scale_inverse'], true) && (float) $value <= 0) {
            throw ValidationException::withMessages(['value' => 'الحد الأقصى يجب أن يكون أكبر من صفر']);
        }

        $isProportional = in_array($operator, ['scale', 'scale_inverse'], true);

        return [
            'name'         => $request->name,
            'field_key'    => $request->field_key === 'custom' ? $request->custom_key : $request->field_key,
            'applies_to'   => $request->input('applies_to', 'all'),
            'operator'     => $operator,
            'value'        => $operator === 'filled' ? null : $value,
            'weight'       => (int) $request->weight,
            'is_mandatory' => !$isProportional && $request->boolean('is_mandatory'),
            'is_active'    => $request->boolean('is_active'),
        ];
    }
}
