<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\ApplicationDecisionService;
use App\Services\DistributionService;
use Illuminate\Http\Request;

/** قائمة الانتظار + المتأخرون في الدفع + ملء الأماكن الشاغرة */
class WaitlistController extends Controller
{
    public function __construct(
        private DistributionService $distribution,
        private ApplicationDecisionService $decisions,
    ) {}

    public function index()
    {
        $lists = [];
        foreach (['male' => 'ذكور', 'female' => 'إناث'] as $g => $label) {
            $lists[$g] = [
                'label'    => $label,
                'capacity' => $this->distribution->capacity($g),
                'groups'   => $this->distribution->waitlist($g)->groupBy(fn ($a) => $a->kind() ?? 'unknown'),
            ];
        }

        $pending = Application::with('student')->where('status', 'pending_payment')
            ->orderByRaw('payment_due_at IS NULL')->orderBy('payment_due_at')->get();
        $overdue = $pending->filter(fn ($a) => $a->payment_due_at && $a->payment_due_at->isPast())->values();

        return view('admin.waitlist.index', compact('lists', 'pending', 'overdue'));
    }

    /** تحريك طالب لأعلى/أسفل داخل فئته في قائمة الانتظار */
    public function move(Request $request, Application $application)
    {
        $request->validate(['direction' => 'required|in:up,down']);
        abort_unless($application->status === 'waitlisted' && $application->student?->gender, 404);

        $group = $this->distribution->waitlist($application->student->gender)
            ->filter(fn ($a) => $a->kind() === $application->kind())->values();
        $i = $group->search(fn ($a) => $a->id === $application->id);
        $j = $request->direction === 'up' ? $i - 1 : $i + 1;

        if (isset($group[$j])) {
            $a = $group[$i]; $b = $group[$j];
            // تثبيت المواضع الحالية ثم التبديل (يمنع تساوي المواضع)
            $this->distribution->renumberWaitlist($a->student->gender);
            [$a, $b] = [$a->fresh(), $b->fresh()];
            [$pa, $pb] = [$a->waitlist_position, $b->waitlist_position];
            $a->update(['waitlist_position' => $pb, 'decision_source' => 'manual']);
            $b->update(['waitlist_position' => $pa, 'decision_source' => 'manual']);
        }
        return back();
    }

    /** ترقية طالب بعينه من الانتظار إلى "ينتظر الدفع" */
    public function promote(Request $request, Application $application)
    {
        $days = $request->validate(['payment_days' => 'nullable|integer|min:1|max:60'])['payment_days'] ?? null;
        abort_unless($application->status === 'waitlisted', 404);
        $warning = $this->decisions->decide($application->load('student'), 'pending_payment', null, auth()->id(), $days);
        return back()->with('success', 'تمت ترقية الطالب إلى مرحلة الدفع' . ($warning ? ' — ' . $warning : ''));
    }

    /** ملء المقاعد الشاغرة تلقائياً من قائمة الانتظار (حسب ترتيبها) */
    public function fill(Request $request)
    {
        $request->validate(['gender' => 'required|in:male,female', 'kind' => 'nullable|in:new,old']);
        $n = $this->distribution->promoteFromWaitlist($request->gender, null, $request->kind, null, strictKind: (bool) $request->kind);
        return back()->with('success', $n ? "تمت ترقية {$n} طالب من قائمة الانتظار" : 'لا توجد مقاعد شاغرة أو لا يوجد منتظرون');
    }

    /** تمديد مهلة الدفع */
    public function extend(Request $request, Application $application)
    {
        $days = $request->validate(['days' => 'required|integer|min:1|max:60'])['days'];
        abort_unless($application->status === 'pending_payment', 404);
        $base = $application->payment_due_at && $application->payment_due_at->isFuture() ? $application->payment_due_at : now();
        $application->update(['payment_due_at' => $base->copy()->addDays($days)]);
        return back()->with('success', "تم تمديد مهلة الدفع {$days} يوم");
    }

    /**
     * إلغاء قبول طلبات لم تُكمل الدفع، وترقية بدلاء من قائمة الانتظار (من نفس الفئة أولاً)
     * ids: طلبات محددة، أو all_overdue=1 لكل المتأخرين
     */
    public function release(Request $request)
    {
        abort_unless(auth()->user()->can('applications.reject'), 403, 'ليس لديك صلاحية رفض الطلبات');
        $data = $request->validate([
            'ids'         => 'nullable|array', 'ids.*' => 'integer',
            'all_overdue' => 'nullable|boolean',
            'refill'      => 'nullable|boolean',
        ]);

        $apps = Application::with('student')->where('status', 'pending_payment')
            ->when($request->boolean('all_overdue'),
                fn ($q) => $q->whereNotNull('payment_due_at')->where('payment_due_at', '<', now()),
                fn ($q) => $q->whereIn('id', $data['ids'] ?? []))
            ->get();

        if ($apps->isEmpty()) {
            return back()->with('error', 'لم يتم تحديد أي طلب');
        }

        $released = 0; $promoted = 0;
        foreach ($apps as $app) {
            $kind = $app->kind(); $gender = $app->student?->gender;
            $this->decisions->decide($app, 'rejected', 'لم يُكمل الدفع في المهلة المحددة', auth()->id());
            $released++;
            if ($request->boolean('refill', true) && $gender) {
                $promoted += $this->distribution->promoteFromWaitlist($gender, null, $kind, 1);
            }
        }

        return back()->with('success', "تم إلغاء {$released} طلب" . ($promoted ? " وترقية {$promoted} من قائمة الانتظار" : ''));
    }
}
