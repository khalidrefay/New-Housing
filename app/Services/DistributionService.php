<?php
namespace App\Services;

use App\Models\Application;
use App\Models\Bed;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DistributionService
{
    public const STRATEGIES = [
        'college' => 'حسب الكلية',
        'level'   => 'حسب المستوى الدراسي',
        'both'    => 'حسب الكلية والمستوى معاً',
        'random'  => 'عشوائي',
    ];

    // ───────────────────────── السعة ─────────────────────────

    /** الأسرة الفارغة المتاحة لجنس معيّن، مرتبة: عمارة ← دور ← شقة ← غرفة ← سرير */
    public function freeBeds(string $gender): Collection
    {
        return Bed::query()
            ->join('rooms', 'rooms.id', '=', 'beds.room_id')
            ->join('apartments', 'apartments.id', '=', 'rooms.apartment_id')
            ->join('floors', 'floors.id', '=', 'apartments.floor_id')
            ->join('buildings', 'buildings.id', '=', 'floors.building_id')
            ->whereNull('beds.user_id')
            ->where('buildings.gender', $gender)
            ->where('buildings.is_active', true)
            ->when(\App\Support\BranchContext::id() !== null, fn ($q) => $q->where('buildings.branch_id', \App\Support\BranchContext::id()))
            ->whereIn('rooms.status', ['available', 'partial'])
            ->orderBy('buildings.id')
            ->orderBy('floors.floor_number')
            ->orderBy('apartments.apartment_number')
            ->orderBy('rooms.room_number')
            ->orderBy('beds.bed_number')
            ->select('beds.*')
            ->with('room.apartment.floor.building')
            ->get();
    }

    /** مقاعد محجوزة لطلاب قُبلوا ولم يُسكَّنوا بعد */
    public function committed(string $gender): int
    {
        return Application::whereIn('status', ['pending_payment', 'payment_confirmed'])
            ->whereHas('student', fn ($q) => $q->where('gender', $gender))
            ->count();
    }

    /** السعة الفعلية المتاحة للقبول الجديد */
    public function capacity(string $gender): int
    {
        return max(0, $this->freeBeds($gender)->count() - $this->committed($gender));
    }

    public function stats(): array
    {
        $out = [];
        foreach (['male' => 'ذكور', 'female' => 'إناث'] as $g => $label) {
            $out[$g] = [
                'label'      => $label,
                'free_beds'  => $this->freeBeds($g)->count(),
                'committed'  => $this->committed($g),
                'capacity'   => $this->capacity($g),
                'waitlist'   => Application::where('status', 'waitlisted')
                                    ->whereHas('student', fn ($q) => $q->where('gender', $g))->count(),
                'to_place'   => Application::where('status', 'payment_confirmed')
                                    ->whereHas('student', fn ($q) => $q->where('gender', $g))->count(),
                'unpaid'     => Application::where('status', 'pending_payment')
                                    ->whereHas('student', fn ($q) => $q->where('gender', $g))->count(),
            ];
        }
        return $out;
    }

    // ───────────────────────── التوزيع التلقائي ─────────────────────────

    /**
     * @return array{plan: array<int, array>, unplaced: int}
     */
    public function distribute(string $strategy, bool $includeUnpaid, bool $apply, ?int $adminId = null, array $genders = ['male', 'female']): array
    {
        $statuses = $includeUnpaid ? ['payment_confirmed', 'pending_payment'] : ['payment_confirmed'];
        $plan = [];
        $unplaced = 0;

        foreach ($genders as $gender) {
            $apps = Application::with('student')
                ->whereIn('status', $statuses)
                ->whereHas('student', fn ($q) => $q->where('gender', $gender))
                ->whereDoesntHave('student.bed')
                ->orderByDesc('score')->orderBy('submitted_at')->orderBy('id')
                ->get();

            $beds = $this->freeBeds($gender);

            // الأعلى نقاطاً يأخذ المتاح، والباقي يبقى كما هو
            $selected = $apps->take($beds->count());
            $unplaced += $apps->count() - $selected->count();

            // ترتيب المختارين بحيث يتجاور أبناء نفس المجموعة
            $selected = $this->orderForGrouping($selected, $strategy)->values();

            foreach ($selected as $i => $app) {
                $bed  = $beds[$i];
                $room = $bed->room;
                $plan[] = [
                    'application' => $app,
                    'bed'         => $bed,
                    'label'       => $this->bedLabel($bed),
                ];
            }
        }

        if ($apply && $plan) {
            DB::transaction(function () use ($plan, $adminId) {
                $rooms = [];
                foreach ($plan as $row) {
                    $row['bed']->update(['user_id' => $row['application']->user_id]);
                    $row['application']->update([
                        'status'            => 'accepted',
                        'waitlist_position' => null,
                        'reviewed_by'       => $adminId,
                        'reviewed_at'       => now(),
                    ]);
                    $rooms[$row['bed']->room_id] = true;
                }
                Room::whereIn('id', array_keys($rooms))->get()->each->refreshStatus();
            });
        }

        return ['plan' => $plan, 'unplaced' => $unplaced];
    }

    private function orderForGrouping(Collection $apps, string $strategy): Collection
    {
        if ($strategy === 'random') {
            return $apps->shuffle();
        }

        $key = function (Application $a) use ($strategy) {
            $d = $a->form_data ?? [];
            $college = (string) ($d['college'] ?? '');
            $level   = str_pad((string) ($d['level'] ?? ''), 2, '0', STR_PAD_LEFT);
            return match ($strategy) {
                'college' => $college,
                'level'   => $level,
                default   => $college . '|' . $level,
            };
        };

        // sortBy في Laravel ثابت (stable) فيحافظ على ترتيب النقاط داخل كل مجموعة
        return $apps->sortBy($key);
    }

    // ───────────────────────── التعديل اليدوي ─────────────────────────

    /** نقل طالب مُسكَّن إلى سرير فارغ */
    public function move(User $student, int $targetBedId): void
    {
        DB::transaction(function () use ($student, $targetBedId) {
            $current = Bed::where('user_id', $student->id)->lockForUpdate()->first();
            if (!$current) {
                throw new \DomainException('الطالب غير مُسكَّن حالياً');
            }
            $target = $this->lockUsableBed($targetBedId, $student->gender);

            $oldRoom = $current->room;
            $current->update(['user_id' => null]);
            $target->update(['user_id' => $student->id]);

            $oldRoom->refreshStatus();
            $target->room->refreshStatus();
        });
    }

    /** إزالة طالب من الغرفة وإعادته لقائمة الانتظار */
    public function remove(User $student, ?int $adminId = null): void
    {
        DB::transaction(function () use ($student, $adminId) {
            $bed = Bed::where('user_id', $student->id)->lockForUpdate()->first();
            if (!$bed) {
                throw new \DomainException('الطالب غير مُسكَّن حالياً');
            }
            $room = $bed->room;
            $bed->update(['user_id' => null]);
            $room->refreshStatus();

            $app = Application::where('user_id', $student->id)->where('status', 'accepted')->latest('id')->first();
            if ($app) {
                $app->update(['status' => 'waitlisted', 'waitlist_position' => null, 'decision_source' => 'manual', 'reviewed_by' => $adminId, 'reviewed_at' => now()]);
            }
            $this->renumberWaitlist($student->gender);

            // المكان الذي فُرِّغ يُعرض على أول طالب في القائمة (غير الطالب المُزال)
            $this->promoteFromWaitlist($student->gender, $app?->id, $app?->kind());
        });
    }

    /** تسكين طالب من قائمة الانتظار يدوياً في سرير فارغ */
    public function assignFromWaitlist(Application $app, int $bedId, ?int $adminId = null): void
    {
        DB::transaction(function () use ($app, $bedId, $adminId) {
            $app = Application::with('student')->lockForUpdate()->findOrFail($app->id);
            if ($app->status !== 'waitlisted') {
                throw new \DomainException('الطلب ليس في قائمة الانتظار');
            }
            $student = $app->student;
            if (Bed::where('user_id', $student->id)->exists()) {
                throw new \DomainException('الطالب مُسكَّن بالفعل');
            }
            $bed = $this->lockUsableBed($bedId, $student->gender);
            $bed->update(['user_id' => $student->id]);
            $bed->room->refreshStatus();
            $app->update([
                'status' => 'accepted', 'waitlist_position' => null,
                'reviewed_by' => $adminId, 'reviewed_at' => now(),
            ]);
            $this->renumberWaitlist($student->gender);
        });
    }

    /** استبدال طالب مُسكَّن بطالب من قائمة الانتظار */
    public function swap(User $placed, Application $waiting, ?int $adminId = null): void
    {
        DB::transaction(function () use ($placed, $waiting, $adminId) {
            $waiting = Application::with('student')->lockForUpdate()->findOrFail($waiting->id);
            if ($waiting->status !== 'waitlisted') {
                throw new \DomainException('الطلب ليس في قائمة الانتظار');
            }
            if ($waiting->student->gender !== $placed->gender) {
                throw new \DomainException('لا يمكن الاستبدال بطالب من جنس مختلف');
            }
            $bed = Bed::where('user_id', $placed->id)->lockForUpdate()->first();
            if (!$bed) {
                throw new \DomainException('الطالب غير مُسكَّن حالياً');
            }

            $bed->update(['user_id' => $waiting->user_id]);

            $oldApp = Application::where('user_id', $placed->id)->where('status', 'accepted')->latest('id')->first();
            $oldApp?->update(['status' => 'waitlisted', 'reviewed_by' => $adminId, 'reviewed_at' => now()]);
            $waiting->update([
                'status' => 'accepted', 'waitlist_position' => null,
                'reviewed_by' => $adminId, 'reviewed_at' => now(),
            ]);
            $this->renumberWaitlist($placed->gender);
        });
    }

    // ───────────────────────── قائمة الانتظار ─────────────────────────

    /** قائمة الانتظار لجنس معيّن بترتيبها الفعلي (الموضع ثم النقاط ثم أسبقية التقديم) */
    public function waitlist(string $gender): Collection
    {
        return Application::with('student')
            ->where('status', 'waitlisted')
            ->whereHas('student', fn ($q) => $q->where('gender', $gender))
            ->orderByRaw('waitlist_position IS NULL')
            ->orderBy('waitlist_position')
            ->orderByDesc('score')->orderBy('submitted_at')->orderBy('id')
            ->get();
    }

    /** ينقل طلباً إلى "ينتظر الدفع" مع تحديد مهلة الدفع */
    public function moveToPayment(Application $app, ?int $days = null, ?int $adminId = null, bool $manual = false): void
    {
        $app->update([
            'status'            => 'pending_payment',
            'waitlist_position' => null,
            'payment_due_at'    => now()->addDays($days ?? (int) config('housing.payment_days', 3)),
            'decision_source'   => $manual ? 'manual' : $app->decision_source,
            'reviewed_by'       => $adminId ?? $app->reviewed_by,
            'reviewed_at'       => now(),
        ]);
    }

    /**
     * ترقية المنتظرين إلى "ينتظر الدفع" كلما توفرت سعة.
     * $preferKind: فئة المقعد الذي فُرِّغ (new/old) — يُرقّى أول منتظر منها، وإن لم يوجد فمن الفئة الأخرى
     * (إلا إذا $strictKind فلا يُرقّى أحد من فئة أخرى).
     * يرجع عدد من تمت ترقيتهم.
     */
    public function promoteFromWaitlist(string $gender, ?int $excludeApplicationId = null, ?string $preferKind = null, ?int $limit = null, bool $strictKind = false): int
    {
        $promoted = 0;
        while ($this->capacity($gender) > 0 && ($limit === null || $promoted < $limit)) {
            $list = $this->waitlist($gender)->reject(fn ($a) => $a->id === $excludeApplicationId)
                ->when($strictKind && $preferKind, fn ($c) => $c->filter(fn ($a) => $a->kind() === $preferKind))->values();
            if ($list->isEmpty()) {
                break;
            }
            $next = ($preferKind ? $list->first(fn ($a) => $a->kind() === $preferKind) : null) ?? $list->first();
            $this->moveToPayment($next);
            $promoted++;
        }
        $this->renumberWaitlist($gender);
        return $promoted;
    }

    /** يعيد ترقيم قائمة الانتظار 1..n داخل كل فئة (جديد / قديم / غير محدد) مع الحفاظ على الترتيب الحالي */
    public function renumberWaitlist(string $gender): void
    {
        $this->waitlist($gender)
            ->groupBy(fn ($a) => $a->kind() ?? 'unknown')
            ->each(fn ($group) => $group->values()->each(function ($app, $i) {
                if ((int) $app->waitlist_position !== $i + 1) {
                    $app->update(['waitlist_position' => $i + 1]);
                }
            }));
    }
    // ───────────────────────── مساعدات ─────────────────────────

    /** يقفل السرير ويتأكد أنه فارغ وغرفته صالحة وجنس عمارته يطابق الطالب */
    private function lockUsableBed(int $bedId, ?string $gender): Bed
    {
        $bed = Bed::with('room.apartment.floor.building')->lockForUpdate()->find($bedId);
        if (!$bed || $bed->user_id) {
            throw new \DomainException('السرير المختار غير متاح');
        }
        if (in_array($bed->room->status, ['maintenance', 'inactive'], true)) {
            throw new \DomainException('الغرفة المختارة غير متاحة (صيانة/معطّلة)');
        }
        $building = $bed->room->apartment->floor->building;
        if (!$building->is_active || $building->gender !== $gender) {
            throw new \DomainException('لا يمكن تسكين الطالب في عمارة مختلفة الجنس أو غير نشطة');
        }
        return $bed;
    }

    public function bedLabel(Bed $bed): string
    {
        $room = $bed->room;
        $apt  = $room->apartment;
        $floor = $apt->floor;
        return "{$floor->building->name} - دور {$floor->floor_number} - شقة {$apt->apartment_number} - غرفة {$room->room_number} - سرير {$bed->bed_number}";
    }
}
