<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\ApplicationDecisionService;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function __construct(private ApplicationDecisionService $decisions) {}

    public function index(Request $request)
    {
        $query = Application::with('student', 'season');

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
            'new' => $this->kindFilter(Application::query(), 'new')->count(),
            'old' => $this->kindFilter(Application::query(), 'old')->count(),
        ];

        return view('admin.applications.index', compact('applications', 'counts', 'kinds'));
    }

    public function show(Application $application)
    {
        $application->load('student', 'season', 'payment', 'reviewer');
        return view('admin.applications.show', compact('application'));
    }

    public function updateStatus(Request $request, Application $application)
    {
        $data = $request->validate([
            'status'           => 'nullable|in:accepted,rejected,waitlisted,pending_payment,submitted',
            'rejection_reason' => 'required_if:status,rejected|nullable|string|max:500',
            'applicant_type'   => 'nullable|in:new,old,none',
            'payment_days'     => 'nullable|integer|min:1|max:60',
        ]);

        // لا قرار ولا تغيير في النوع ⇒ لا شيء لتنفيذه
        if (empty($data['status']) && empty($data['applicant_type'])) {
            return back()->with('error', 'اختر قراراً (قبول / انتظار / رفض / إعادة للمراجعة) أو غيّر نوع الطالب أولاً');
        }

        // الرفض له صلاحية مستقلة عن المراجعة (قبول / انتظار)
        abort_if(($data['status'] ?? null) === 'rejected' && !auth()->user()->can('applications.reject'), 403, 'ليس لديك صلاحية رفض الطلبات');

        try {
            if (isset($data['applicant_type'])) {
                $this->decisions->setKind($application, $data['applicant_type'] === 'none' ? null : $data['applicant_type']);
            }
            if (empty($data['status'])) {
                return back()->with('success', 'تم تحديث نوع الطالب');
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
            'redirect_to'      => 'nullable|in:applications,waitlist',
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

        $back = match ($data['redirect_to'] ?? null) {
            'applications' => redirect()->route('admin.applications.index', ['status' => $data['action'] === 'submitted' ? 'submitted' : $data['action'], 'sort' => 'score']),
            'waitlist'     => redirect()->route('admin.waitlist.index'),
            default        => back(),
        };
        $back = $back->with('success', "تم تحديث {$ok} طلب");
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
