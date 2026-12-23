<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\FormField;
use App\Services\ApplicationDecisionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ApplicationController extends Controller
{
    public function __construct(private ApplicationDecisionService $decisions) {}

    public function index(Request $request)
    {
        // المسودات تخص الطالب حتى يرسلها
        $query = Application::with('student', 'season')->where('status', '!=', 'draft');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('type')) {
            $this->kindFilter($query, $request->type);
        }
        if ($request->filled('gender')) {
            $query->whereHas('student', fn ($q) => $q->where('gender', $request->gender));
        }
        if ($request->filled('search')) {
            $query->whereHas('student', fn ($q) =>
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%')
            );
        }
        $sort = $request->input('sort', 'latest');
        $query = match ($sort) {
            'score'  => $query->orderByDesc('score')->orderBy('submitted_at'),
            'oldest' => $query->orderBy('submitted_at'),
            default  => $query->latest('submitted_at'),
        };

        $applications = $query->paginate(25)->withQueryString();

        $counts = [];
        foreach (['submitted', 'pending_payment', 'payment_confirmed', 'accepted', 'rejected', 'waitlisted'] as $st) {
            $counts[$st] = Application::where('status', $st)->count();
        }
        $kinds = [
            'new' => $this->kindFilter(Application::where('status', '!=', 'draft'), 'new')->count(),
            'old' => $this->kindFilter(Application::where('status', '!=', 'draft'), 'old')->count(),
        ];

        return view('admin.applications.index', compact('applications', 'counts', 'kinds'));
    }

    public function show(Application $application)
    {
        $application->load('student', 'season', 'payment', 'payments.confirmedBy', 'reviewer');
        $fields = FormField::orderBy('sort_order')->get()->keyBy('name');
        return view('admin.applications.show', compact('application', 'fields'));
    }

    /** ملف رفعه الطالب ضمن النموذج */
    public function file(Application $application, string $field)
    {
        $path = $application->form_data[$field] ?? null;
        abort_unless(is_string($path) && str_starts_with($path, "applications/{$application->id}/"), 404);
        // المجلد المشترك مع بوابة الطالب، أو القرص الخاص للملفات الأقدم
        foreach (['shared', 'local'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->response($path);
            }
        }
        abort(404);
    }

    public function updateStatus(Request $request, Application $application)
    {
        $data = $request->validate([
            'status'           => 'required|in:accepted,rejected,waitlisted,pending_payment,submitted,draft',
            'rejection_reason' => 'required_if:status,rejected|nullable|string|max:500',
            'applicant_type'   => 'nullable|in:new,old,none',
            'payment_days'     => 'nullable|integer|min:1|max:60',
        ]);

        // الرفض له صلاحية مستقلة عن المراجعة (قبول / انتظار)
        abort_if($data['status'] === 'rejected' && !auth()->user()->can('applications.reject'), 403, 'ليس لديك صلاحية رفض الطلبات');

        try {
            if (isset($data['applicant_type'])) {
                $this->decisions->setKind($application, $data['applicant_type'] === 'none' ? null : $data['applicant_type']);
            }
            $warning = $this->decisions->decide($application->fresh('student'), $data['status'], $data['rejection_reason'] ?? null,
                auth()->id(), $data['payment_days'] ?? null);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'تم تحديث حالة الطلب' . ($warning ? ' — ' . $warning : ''));
    }

    /** تعديل جماعي لحالة عدة طلبات */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'ids'              => 'required|array|min:1|max:500',
            'ids.*'            => 'integer',
            'action'           => 'required|in:pending_payment,waitlisted,rejected,submitted',
            'rejection_reason' => 'required_if:action,rejected|nullable|string|max:500',
            'payment_days'     => 'nullable|integer|min:1|max:60',
        ]);
        abort_if($data['action'] === 'rejected' && !auth()->user()->can('applications.reject'), 403, 'ليس لديك صلاحية رفض الطلبات');

        $ok = 0; $errors = [];
        // Application مفلتر بالفرع، فلا يمكن لمستخدم تعديل طلب فرع آخر عبر المعرّفات
        foreach (Application::with('student')->whereIn('id', $data['ids'])->get() as $app) {
            try {
                $this->decisions->decide($app, $data['action'], $data['rejection_reason'] ?? null, auth()->id(), $data['payment_days'] ?? null);
                $ok++;
            } catch (\DomainException $e) {
                $errors[] = $e->getMessage();
            }
        }

        $back = back()->with('success', "تم تحديث {$ok} طلب");
        return $errors ? $back->with('error', implode(' | ', array_unique($errors))) : $back;
    }

    /** يطبّق فلتر الفئة (جديد/قديم) على العمود أو على form_data.student_type */
    private function kindFilter($query, string $kind)
    {
        $values = $kind === 'new' ? ['new', 'جديد', 'طالب جديد'] : ['old', 'قديم', 'طالب قديم'];
        return $query->where(fn ($q) => $q->whereIn('applicant_type', $values)
            ->orWhere(fn ($w) => $w->whereNull('applicant_type')
                ->whereIn('form_data->student_type', $values)));
    }
}
