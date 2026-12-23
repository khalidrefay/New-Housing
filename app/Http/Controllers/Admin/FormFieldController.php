<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\FormField;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FormFieldController extends Controller
{
    public function index()
    {
        $fields = FormField::orderBy('sort_order')->orderBy('id')->get();
        $usage  = $fields->mapWithKeys(fn ($f) => [$f->id => $this->usageCount($f)]);
        return view('admin.form-fields.index', compact('fields', 'usage'));
    }

    /** ترتيب جديد كامل بعد السحب والإفلات */
    public function reorder(Request $request)
    {
        $ids = $request->validate(['order' => 'required|array', 'order.*' => 'integer|distinct|exists:form_fields,id'])['order'];
        DB::transaction(function () use ($ids) {
            // أي حقل أُضيف من جلسة أخرى أثناء السحب يبقى في النهاية
            $rest = FormField::whereNotIn('id', $ids)->orderBy('sort_order')->pluck('id')->all();
            foreach ([...$ids, ...$rest] as $pos => $id) {
                FormField::whereKey($id)->update(['sort_order' => $pos + 1]);
            }
        });
        return response()->json(['ok' => true]);
    }

    public function create()
    {
        return view('admin.form-fields.form', ['field' => new FormField(['is_active' => true, 'type' => 'text'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['sort_order'] = (FormField::max('sort_order') ?? 0) + 1;
        FormField::create($data);

        return redirect()->route('admin.form-fields.index')->with('success', 'تمت إضافة الحقل');
    }

    public function edit(FormField $field)
    {
        return view('admin.form-fields.form', compact('field'));
    }

    public function update(Request $request, FormField $field)
    {
        $data = $this->validated($request, $field);

        // الحقل المحمي (رقم قومي، رقم قيد...) لا يتغير مفتاحه ولا نوعه ولا يُعطَّل ولا يُجعل اختيارياً
        if ($field->is_protected) {
            unset($data['name'], $data['type']);
            $data['is_active']   = true;
            $data['is_required'] = true;
        }

        $field->update($data);

        return redirect()->route('admin.form-fields.index')->with('success', 'تم تحديث الحقل');
    }

    public function toggle(FormField $field)
    {
        if ($field->is_protected) {
            return back()->with('error', 'الحقل المحمي لا يمكن تعطيله');
        }
        $field->update(['is_active' => !$field->is_active]);
        return back()->with('success', $field->is_active ? 'تم تفعيل الحقل' : 'تم تعطيل الحقل');
    }

    public function move(Request $request, FormField $field)
    {
        $request->validate(['direction' => 'required|in:up,down']);

        $all = FormField::orderBy('sort_order')->orderBy('id')->get()->values();
        $i = $all->search(fn ($f) => $f->id === $field->id);
        $j = $request->direction === 'up' ? $i - 1 : $i + 1;

        if (isset($all[$j])) {
            // نعيد ترقيم الكل لتفادي تساوي قيم sort_order
            $order = $all->pluck('id')->all();
            [$order[$i], $order[$j]] = [$order[$j], $order[$i]];
            foreach ($order as $pos => $id) {
                FormField::whereKey($id)->update(['sort_order' => $pos + 1]);
            }
        }
        return back();
    }

    public function destroy(Request $request, FormField $field)
    {
        if ($field->is_protected) {
            return back()->with('error', 'الحقل المحمي لا يمكن حذفه');
        }
        if (($n = $this->usageCount($field)) && !$request->boolean('confirmed')) {
            return back()->with('error', "الحقل «{$field->label}» به بيانات في {$n} طلب. أكّد الحذف أو عطّله بدلاً من ذلك");
        }
        $field->delete();
        return back()->with('success', 'تم حذف الحقل');
    }

    /** عدد الطلبات (في كل الفروع) التي بها بيانات لهذا الحقل */
    private function usageCount(FormField $field): int
    {
        return Application::withoutGlobalScopes()->whereNotNull("form_data->{$field->name}")->count();
    }

    private function validated(Request $request, ?FormField $field = null): array
    {
        $data = $request->validate([
            'label'       => 'required|string|max:100',
            'name'        => ['required', 'string', 'max:60', 'regex:/^[a-z][a-z0-9_]*$/', Rule::unique('form_fields', 'name')->ignore($field?->id)],
            'type'        => ['required', Rule::in(array_keys(FormField::TYPES))],
            'options'     => 'nullable|string|max:2000',
        ], [
            'name.regex' => 'المفتاح بحروف إنجليزية صغيرة وأرقام و _ فقط ويبدأ بحرف (مثل: national_id)',
        ]);

        $options = null;
        if ($data['type'] === 'select') {
            $options = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) ($data['options'] ?? '')))));
            if (count($options) < 2) {
                throw ValidationException::withMessages(['options' => 'اكتب خيارين على الأقل (كل خيار في سطر)']);
            }
        }

        return [
            'label'       => $data['label'],
            'name'        => $data['name'],
            'type'        => $data['type'],
            'options'     => $options,
            'is_required' => $request->boolean('is_required'),
            'is_active'   => $request->boolean('is_active'),
        ];
    }
}
