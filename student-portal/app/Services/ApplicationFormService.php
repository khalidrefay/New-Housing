<?php
namespace App\Services;

use App\Models\Application;
use App\Models\BedAssignment;
use App\Models\FormField;
use App\Models\HousingSeason;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** نموذج التقديم الديناميكي: يبني قواعد التحقق من form_fields ويحفظ الطلب كمسودة أو يرسله */
class ApplicationFormService
{
    public function fields(): Collection
    {
        return FormField::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
    }

    /** طلب الطالب في الموسم الفعّال، أو آخر طلب له إن لم يوجد موسم فعّال */
    public function current(User $student): ?Application
    {
        $season = HousingSeason::active();
        $query  = Application::with('season', 'payment')->where('user_id', $student->id);

        return $season
            ? (clone $query)->where(fn ($q) => $q->where('housing_season_id', $season->id)->orWhereNull('housing_season_id'))->latest('id')->first()
            : $query->latest('id')->first();
    }

    /** من سبق له السكن يُحتسب قديماً تلقائياً */
    public function isReturning(User $student, ?Application $current = null): bool
    {
        return BedAssignment::where('user_id', $student->id)->exists()
            || Application::where('user_id', $student->id)->where('status', 'accepted')
                ->when($current, fn ($q) => $q->whereKeyNot($current->id))->exists();
    }

    public function save(Request $request, User $student, bool $submit): Application
    {
        $season = HousingSeason::active();
        $app    = $this->current($student);

        if ($app && $app->status !== 'draft') {
            throw new \DomainException('تم إرسال طلبك بالفعل ولا يمكن تعديله إلا بموافقة الإدارة');
        }
        // طلب أعادته الإدارة للتعديل يُقبل حتى بعد إغلاق باب التقديم
        if (!$app?->reviewed_at && !$season?->isOpen()) {
            throw new \DomainException('باب التقديم مغلق حالياً');
        }

        $fields = $this->fields();
        $data   = $this->validate($request, $fields, $app, $submit);

        return DB::transaction(function () use ($request, $student, $submit, $season, $fields, $data) {
            User::whereKey($student->id)->lockForUpdate()->first();   // يمنع إنشاء طلبين بضغطتين متتاليتين
            $app = $this->current($student) ?? Application::create([
                'user_id' => $student->id, 'housing_season_id' => $season?->id, 'branch_id' => $student->branch_id,
                'form_data' => [], 'status' => 'draft',
            ]);
            if ($app->status !== 'draft') {
                throw new \DomainException('تم إرسال طلبك بالفعل');
            }

            $form = $app->form_data ?? [];
            foreach ($fields as $f) {
                if ($f->type === 'file') {
                    if ($file = $request->file("form.{$f->name}")) {
                        if (!empty($form[$f->name])) {
                            Storage::disk('shared')->delete($form[$f->name]);
                        }
                        $form[$f->name] = $file->store("applications/{$app->id}", 'shared');
                    }
                } elseif ($f->type === 'checkbox') {
                    $form[$f->name] = $request->boolean("form.{$f->name}") ? 'نعم' : null;
                } else {
                    $form[$f->name] = $data['form'][$f->name] ?? null;
                }
            }

            $app->form_data      = $form;
            $app->applicant_type = $this->isReturning($student, $app) ? 'old' : ($data['applicant_type'] ?? null);
            if ($submit) {
                $app->status           = 'submitted';
                $app->submitted_at     = $app->submitted_at ?? now();   // التعديل بموافقة الأدمن لا يُفقد الطالب أسبقيته
                $app->rejection_reason = null;
            }
            $app->save();

            if ($submit && !empty($form['phone'])) {
                $student->update(['phone' => $form['phone']]);
            }
            return $app;
        });
    }

    private function validate(Request $request, Collection $fields, ?Application $app, bool $submit): array
    {
        $rules  = ['applicant_type' => [$submit ? 'required' : 'nullable', 'in:new,old'], 'form' => 'array'];
        $labels = ['applicant_type' => 'نوع الطالب'];

        foreach ($fields as $f) {
            $hasFile  = $f->type === 'file' && !empty($app?->form_data[$f->name]);
            $required = $submit && $f->is_required && !$hasFile;

            $rules["form.{$f->name}"]  = [
                $f->type === 'checkbox' ? ($required ? 'accepted' : 'nullable') : ($required ? 'required' : 'nullable'),
                ...$this->typeRules($f),
            ];
            $labels["form.{$f->name}"] = $f->label;
        }

        return Validator::make($request->all(), $rules, [
            'form.national_id.regex' => 'الرقم القومي يجب أن يتكون من 14 رقماً',
            'form.phone.regex'       => 'رقم الهاتف يجب أن يتكون من 11 رقماً ويبدأ بـ 01',
        ], $labels)->validate();
    }

    private function typeRules(FormField $f): array
    {
        // حقول لها معنى ثابت في النظام مهما كان نوعها
        $special = match ($f->name) {
            'national_id' => ['string', 'regex:/^[0-9]{14}$/'],
            'phone'       => ['string', 'regex:/^01[0-9]{9}$/'],
            'gpa'         => ['numeric', 'between:0,100'],
            default       => null,
        };

        return $special ?? match ($f->type) {
            'number'   => ['numeric'],
            'email'    => ['email', 'max:150'],
            'tel'      => ['string', 'regex:/^[0-9+]{7,15}$/'],
            'textarea' => ['string', 'max:2000'],
            'select'   => [Rule::in($f->options ?? [])],
            'file'     => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'date'     => ['date'],
            'checkbox' => [],
            default    => ['string', 'max:255'],
        };
    }
}
