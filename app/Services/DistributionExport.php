<?php
namespace App\Services;

use App\Models\Application;
use App\Models\Bed;
use Illuminate\Support\Collection;

/** بناء جداول تصدير التوزيع: المُسكَّنون فعلياً، أو خطة معاينة لم تُحفظ */
class DistributionExport
{
    private const HEADERS = ['الفرع', 'العمارة', 'الدور', 'الشقة', 'الغرفة', 'السرير', 'اسم الطالب', 'النوع', 'البريد', 'الهاتف', 'الكلية', 'المستوى', 'النقاط', 'حالة الدفع'];
    private const WIDTHS  = [14, 28, 8, 9, 9, 9, 28, 10, 28, 15, 18, 9, 9, 16];

    public function __construct(private DistributionService $distribution) {}

    /** المُسكَّنون حالياً في الأسرّة (مفلتر بفرع المستخدم تلقائياً) */
    public function placements(array $genders): array
    {
        $beds = Bed::with(['student', 'room.apartment.floor.building.branch'])
            ->whereNotNull('user_id')
            ->whereHas('room.apartment.floor.building', fn ($q) => $q->whereIn('gender', $genders))
            ->get()
            ->sortBy(fn ($b) => sprintf('%08d-%03d-%s-%s-%02d',
                $b->room->apartment->floor->building_id, $b->room->apartment->floor->floor_number,
                $b->room->apartment->apartment_number, $b->room->room_number, $b->bed_number))
            ->values();

        $apps = Application::with('payment')->whereIn('user_id', $beds->pluck('user_id'))
            ->latest('id')->get()->unique('user_id')->keyBy('user_id');

        $rows = $beds->map(function (Bed $b) use ($apps) {
            $app = $apps->get($b->user_id);
            return $this->row($b, $b->student, $app);
        });

        return $this->sheets($beds->map(fn ($b) => $b->room->apartment->floor->building->gender), $rows, $genders);
    }

    /** خطة توزيع لم تُحفظ بعد (من نتيجة المعاينة) */
    public function plan(array $plan, array $genders): array
    {
        $col  = collect($plan);
        $rows = $col->map(fn ($p) => $this->row($p['bed'], $p['application']->student, $p['application']));
        return $this->sheets($col->map(fn ($p) => $p['application']->student->gender), $rows, $genders);
    }

    // ───────────────────────── داخلي ─────────────────────────

    private function row(Bed $bed, $student, ?Application $app): array
    {
        $apt = $bed->room->apartment;
        $fd  = $app?->form_data ?? [];
        return [
            $apt->floor->building->branch?->name ?? '—',
            $apt->floor->building->name,
            $apt->floor->floor_number,
            $apt->apartment_number,
            $bed->room->room_number,
            $bed->bed_number,
            $student?->name ?? '—',
            $app?->kind_arabic ?? '—',
            $student?->email ?? '—',
            $student?->phone ?? '—',
            $fd['college'] ?? '—',
            $fd['level'] ?? '—',
            $app?->score ?? '—',
            $app?->payment ? $app->payment->status_arabic : '—',
        ];
    }

    /** ورقة لكل جنس مطلوب (ذكور / إناث) حتى لا يختلطا */
    private function sheets(Collection $genderOfRow, Collection $rows, array $genders): array
    {
        $labels = ['male' => 'ذكور', 'female' => 'إناث'];
        $out = [];
        foreach ($genders as $g) {
            $out[$labels[$g]] = [
                'headers' => self::HEADERS,
                'widths'  => self::WIDTHS,
                'rows'    => $rows->filter(fn ($r, $i) => $genderOfRow[$i] === $g)->values()->all(),
            ];
        }
        return $out;
    }
}
