<?php
namespace App\Services;

use App\Models\Application;
use App\Models\Attendance;
use App\Models\BedAssignment;
use App\Models\Building;
use App\Models\Complaint;
use App\Models\Payment;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * يبني كل التقارير بصيغة واحدة تُعرض على الشاشة وتُصدَّر Excel/PDF بنفس البيانات:
 *   ['title' => ..., 'subtitle' => ..., 'tables' => [['heading' => ..., 'columns' => [...], 'rows' => [[...]]]]]
 */
class ReportService
{
    /** المفتاح => [العنوان, الفلاتر المستخدمة] */
    public const REPORTS = [
        'occupancy'    => ['الإشغال',              ['building']],
        'applications' => ['الطلبات',              ['season']],
        'payments'     => ['المدفوعات',            ['season']],
        'complaints'   => ['الشكاوى والصيانة',     ['month', 'building']],
        'absences'     => ['الغياب بدون إذن',      ['month', 'building']],
        'attendance'   => ['سجل الحضور التفصيلي',  ['month', 'building']],
    ];

    /** @param array{month: string, building_id: ?int, season_id: ?int} $filters */
    public function admin(string $key, array $filters): array
    {
        return match ($key) {
            'occupancy'    => $this->occupancy($filters['building_id']),
            'applications' => $this->applications($filters['season_id']),
            'payments'     => $this->payments($filters['season_id']),
            'complaints'   => $this->complaints($filters['month'], $filters['building_id']),
            'absences'     => $this->absences($filters['month'], $filters['building_id']),
            'attendance'   => $this->attendance($filters['month'], $filters['building_id']),
        };
    }

    // ───────────────────────── تقارير الإدارة ─────────────────────────

    private function occupancy(?int $buildingId): array
    {
        $rooms = Room::with('apartment.floor.building.branch')
            ->withCount(['beds', 'beds as occupied_count' => fn ($q) => $q->whereNotNull('user_id')])
            ->whereHas('apartment.floor.building', fn ($q) => $q->when($buildingId, fn ($w) => $w->whereKey($buildingId)))
            ->get()
            ->sortBy(fn ($r) => [$r->apartment->floor->building_id, $r->apartment->floor->floor_number, $r->apartment->apartment_number, $r->room_number]);

        $summary = $rooms->groupBy(fn ($r) => $r->apartment->floor->building_id)->map(function ($g) {
            $b = $g->first()->apartment->floor->building;
            [$total, $busy] = [$g->sum('beds_count'), $g->sum('occupied_count')];
            return [$b->branch?->name ?? '—', $b->name, $b->gender_arabic, $g->count(), $total, $busy, $total - $busy, $this->percent($busy, $total)];
        })->values()->all();

        return $this->make('تقرير الإشغال', now()->format('Y-m-d'), [
            ['إشغال العمارات', ['الفرع', 'العمارة', 'النوع', 'الغرف', 'الأسرّة', 'المشغول', 'الفارغ', 'نسبة الإشغال'], $summary],
            ['إشغال الغرف', ['العمارة', 'الدور', 'الشقة', 'الغرفة', 'النوع', 'الحالة', 'المشغول', 'الأسرّة', 'نسبة الإشغال'],
                $rooms->map(fn ($r) => [
                    $r->apartment->floor->building->name, $r->apartment->floor->floor_number, $r->apartment->apartment_number, $r->room_number,
                    $r->type_arabic, $r->status_arabic, $r->occupied_count, $r->beds_count, $this->percent($r->occupied_count, $r->beds_count),
                ])->values()->all()],
        ]);
    }

    private function applications(?int $seasonId): array
    {
        $apps = Application::with('student', 'season', 'branch')->where('status', '!=', 'draft')
            ->when($seasonId, fn ($q) => $q->where('housing_season_id', $seasonId))
            ->orderByDesc('submitted_at')->get();

        return $this->make('تقرير الطلبات', $this->seasonLabel($seasonId), [
            ['حسب الحالة', ['الحالة', 'ذكور', 'إناث', 'الإجمالي'], $this->byGender($apps->groupBy('status_arabic'), $apps)],
            ['حسب الكلية', ['الكلية', 'ذكور', 'إناث', 'الإجمالي'], $this->byGender($apps->groupBy(fn ($a) => $a->form_data['college'] ?? 'غير محدد'), $apps)],
            ['تفاصيل الطلبات', ['رقم الطلب', 'الطالب', 'البريد', 'الفرع', 'نوع الطالب', 'الكلية', 'المستوى', 'النقاط', 'الحالة', 'تاريخ التقديم'],
                $apps->map(fn ($a) => [
                    $a->id, $a->student?->name ?? '—', $a->student?->email ?? '—', $a->branch?->name ?? '—', $a->kind_arabic,
                    $a->form_data['college'] ?? '—', $a->form_data['level'] ?? '—', (float) $a->score, $a->status_arabic, $a->submitted_at?->format('Y-m-d') ?? '—',
                ])->all()],
        ]);
    }

    private function payments(?int $seasonId): array
    {
        $payments = Payment::with('application.student', 'confirmedBy')
            ->when($seasonId, fn ($q) => $q->whereHas('application', fn ($a) => $a->where('housing_season_id', $seasonId)))
            ->latest()->get();
        $unpaid = Application::with('student', 'season')->where('status', 'pending_payment')
            ->when($seasonId, fn ($q) => $q->where('housing_season_id', $seasonId))->get();

        $groups = [
            'المُحصَّل'        => ['confirmed'],
            'المُعلَّق'        => ['pending', 'receipt_uploaded', 'processing'],
            'المرفوض / الفاشل' => ['rejected', 'failed'],
        ];
        $summary = [];
        foreach ($groups as $label => $statuses) {
            $g = $payments->whereIn('status', $statuses);
            $summary[] = [$label, $g->count(), (float) $g->sum('amount')];
        }

        return $this->make('تقرير المدفوعات', $this->seasonLabel($seasonId), [
            ['الملخص', ['البند', 'عدد العمليات', 'المبلغ (ج.م)'], $summary],
            ['مقبولون لم يسددوا بعد', ['رقم الطلب', 'الطالب', 'الرسوم (ج.م)', 'آخر موعد للدفع'],
                $unpaid->map(fn ($a) => [$a->id, $a->student?->name ?? '—', (float) ($a->season?->fee_amount ?? 0), $a->payment_due_at?->format('Y-m-d') ?? '—'])->all()],
            ['تفاصيل العمليات', ['رقم الطلب', 'الطالب', 'المبلغ (ج.م)', 'الطريقة', 'الحالة', 'مرجع البوابة', 'أكّدها', 'التاريخ'],
                $payments->map(fn ($p) => [
                    $p->application_id, $p->application?->student?->name ?? '—', (float) $p->amount, $p->method_arabic, $p->status_arabic,
                    $p->transaction_id ?? '—', $p->confirmedBy?->name ?? ($p->status === 'confirmed' ? 'البوابة' : '—'), $p->created_at->format('Y-m-d'),
                ])->all()],
        ]);
    }

    private function complaints(string $month, ?int $buildingId): array
    {
        $list = $this->complaintsIn($month, $buildingId ? [$buildingId] : null);

        return $this->make('تقرير الشكاوى والصيانة', "شهر {$month}", [
            ['حسب النوع', $this->complaintColumns('النوع'), $this->complaintGroups($list->groupBy('type_arabic'))],
            ['حسب الأولوية', $this->complaintColumns('الأولوية'), $this->complaintGroups($list->groupBy('priority_arabic'))],
            ['حسب العمارة', $this->complaintColumns('العمارة'), $this->complaintGroups($list->groupBy(fn ($c) => $c->building?->name ?? '—'))],
            $this->complaintDetails($list),
        ]);
    }

    private function absences(string $month, ?int $buildingId): array
    {
        $rows = $this->attendanceIn($month, $buildingId ? [$buildingId] : null)->where('status', 'absent')
            ->groupBy('student_id')->sortByDesc(fn ($g) => $g->count())
            ->map(fn ($g) => [
                $g->first()->student?->name ?? '—', $g->first()->student?->phone ?? '—', $g->pluck('building.name')->unique()->implode('، '),
                $g->count(), $g->sortBy('date')->map(fn ($a) => $a->date->format('d/m'))->implode('، '),
            ])->values()->all();

        return $this->make('تقرير الغياب بدون إذن', "شهر {$month}", [
            ['الطلاب مرتبون حسب أيام الغياب', ['الطالب', 'الهاتف', 'العمارة', 'أيام الغياب', 'التواريخ'], $rows],
        ]);
    }

    private function attendance(string $month, ?int $buildingId): array
    {
        return $this->make('سجل الحضور', "شهر {$month}", [
            ['السجل اليومي', ['العمارة', 'الطالب', 'التاريخ', 'الحالة', 'ملاحظة'],
                $this->attendanceIn($month, $buildingId ? [$buildingId] : null)->sortBy(fn ($a) => [$a->building_id, $a->date->timestamp])
                    ->map(fn ($a) => [$a->building?->name ?? '—', $a->student?->name ?? '—', $a->date->format('Y-m-d'), $a->status_arabic, $a->note ?? ''])->values()->all()],
        ]);
    }

    // ───────────────────────── تقرير المشرف الشهري ─────────────────────────

    /** @param Collection<int, Building> $buildings */
    public function supervisorMonthly(Collection $buildings, string $month): array
    {
        [$from, $to] = $this->range($month);
        $ids        = $buildings->pluck('id')->all();
        $attendance = $this->attendanceIn($month, $ids)->groupBy('student_id')->sortByDesc(fn ($g) => $g->where('status', 'absent')->count());
        $complaints = $this->complaintsIn($month, $ids);

        $stays = BedAssignment::with('student', 'building', 'bed.room.apartment')->whereIn('building_id', $ids);
        $in    = (clone $stays)->whereBetween('assigned_at', [$from, $to])->get()->map(fn ($s) => ['وصول', $s, $s->assigned_at]);
        $out   = (clone $stays)->whereBetween('released_at', [$from, $to])->get()->map(fn ($s) => ['مغادرة', $s, $s->released_at]);

        return $this->make('التقرير الشهري للمشرف', "شهر {$month} — " . $buildings->pluck('name')->implode('، '), [
            ['ملخص الحضور (الأكثر غياباً أولاً)', ['الطالب', 'حضور', 'غياب', 'بإذن', 'نسبة الحضور'],
                $attendance->map(fn ($g) => [
                    $g->first()->student?->name ?? '—', $g->where('status', 'present')->count(), $g->where('status', 'absent')->count(),
                    $g->where('status', 'excused')->count(), $this->percent($g->where('status', 'present')->count(), $g->count()),
                ])->values()->all()],
            ['الشكاوى حسب النوع', $this->complaintColumns('النوع'), $this->complaintGroups($complaints->groupBy('type_arabic'))],
            $this->complaintDetails($complaints),
            ['تغييرات العمارة', ['الحركة', 'الطالب', 'العمارة', 'الشقة', 'الغرفة', 'التاريخ'],
                $in->concat($out)->sortBy(fn ($r) => $r[2])->map(fn ($r) => [
                    $r[0], $r[1]->student?->name ?? '—', $r[1]->building?->name ?? '—',
                    $r[1]->bed?->room?->apartment?->apartment_number ?? '—', $r[1]->bed?->room?->room_number ?? '—', $r[2]->format('Y-m-d'),
                ])->values()->all()],
        ]);
    }

    // ───────────────────────── مساعدات ─────────────────────────

    /** @return array{0: Carbon, 1: Carbon} */
    public function range(string $month): array
    {
        $from = Carbon::createFromFormat('!Y-m', $month);
        return [$from, $from->copy()->endOfMonth()];
    }

    private function attendanceIn(string $month, ?array $buildingIds): Collection
    {
        return Attendance::with('student', 'building')->whereBetween('date', $this->range($month))
            ->when($buildingIds !== null, fn ($q) => $q->whereIn('building_id', $buildingIds))->get();
    }

    private function complaintsIn(string $month, ?array $buildingIds): Collection
    {
        return Complaint::with('building', 'room.apartment', 'reporter')->whereBetween('created_at', $this->range($month))
            ->when($buildingIds !== null, fn ($q) => $q->whereIn('building_id', $buildingIds))->oldest()->get();
    }

    private function complaintColumns(string $first): array
    {
        return [$first, 'الإجمالي', ...array_values(Complaint::STATUSES), 'متوسط الاستجابة (ساعة)', 'متوسط الحل (ساعة)'];
    }

    private function complaintGroups(Collection $groups): array
    {
        $avg = fn ($values) => ($v = $values->filter(fn ($x) => $x !== null))->isEmpty() ? '—' : round($v->avg(), 1);

        return $groups->sortByDesc(fn ($g) => $g->count())->map(fn ($g, $label) => [
            $label, $g->count(), ...array_map(fn ($s) => $g->where('status', $s)->count(), array_keys(Complaint::STATUSES)),
            $avg($g->map->responseHours()), $avg($g->map->resolutionHours()),
        ])->values()->all();
    }

    private function complaintDetails(Collection $list): array
    {
        return ['تفاصيل الشكاوى', ['الرقم', 'العنوان', 'النوع', 'الأولوية', 'العمارة', 'الغرفة', 'المُبلِّغ', 'الحالة', 'الاستجابة (ساعة)', 'الحل (ساعة)', 'التاريخ'],
            $list->map(fn ($c) => [
                $c->id, $c->title, $c->type_arabic, $c->priority_arabic, $c->building?->name ?? '—',
                $c->room ? $c->room->apartment->apartment_number . '-' . $c->room->room_number : '—', $c->reporter?->name ?? '—',
                $c->status_arabic, $c->responseHours() ?? '—', $c->resolutionHours() ?? '—', $c->created_at->format('Y-m-d'),
            ])->all()];
    }

    private function byGender(Collection $groups, Collection $all): array
    {
        $count = fn ($g, $gender) => $g->filter(fn ($a) => $a->student?->gender === $gender)->count();
        $rows  = $groups->sortByDesc(fn ($g) => $g->count())
            ->map(fn ($g, $label) => [$label, $count($g, 'male'), $count($g, 'female'), $g->count()])->values()->all();

        return $rows ? [...$rows, ['الإجمالي', $count($all, 'male'), $count($all, 'female'), $all->count()]] : [];
    }

    private function percent(int $part, int $total): string
    {
        return ($total ? round($part / $total * 100, 1) : 0) . '%';
    }

    private function seasonLabel(?int $id): string
    {
        return $id ? 'موسم ' . \App\Models\HousingSeason::find($id)?->name : 'كل المواسم';
    }

    private function make(string $title, string $subtitle, array $tables): array
    {
        return ['title' => $title, 'subtitle' => $subtitle, 'tables' => array_map(
            fn ($t) => ['heading' => $t[0], 'columns' => $t[1], 'rows' => $t[2]], $tables)];
    }
}
