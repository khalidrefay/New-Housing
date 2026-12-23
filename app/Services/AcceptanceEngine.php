<?php
namespace App\Services;

use App\Models\AcceptanceCriterion;
use App\Models\AdmissionRound;
use App\Models\Application;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AcceptanceEngine
{
    /** أساس ترتيب المتقدمين داخل كل فئة */
    public const BASES = [
        'score'      => 'النقاط حسب معايير القبول',
        'first_come' => 'أسبقية التقديم',
        'random'     => 'قرعة عشوائية',
    ];

    public function __construct(private DistributionService $distribution) {}

    // ───────────────────────── الإعدادات ─────────────────────────

    public static function defaults(): array
    {
        return [
            'name'         => null,
            'min_score'    => null,   // يُطبَّق على الفئات المرتّبة بالنقاط فقط
            'new_percent'  => null,   // null = بدون حصص (الجميع في ترتيب واحد)
            'basis_new'    => 'score',
            'basis_old'    => null,   // null = نفس أساس الجدد
            'seats_male'   => null,   // null = كل المقاعد المتاحة
            'seats_female' => null,
            'spillover'    => true,   // المقاعد غير المستغلة في فئة تذهب للفئة الأخرى
            'college_quotas' => [],   // [الكلية => نسبة مئوية]: الحد الأقصى لنصيب الكلية من المقاعد
            'payment_days' => (int) config('housing.payment_days', 3),
        ];
    }

    public static function normalize(array $in): array
    {
        $d = self::defaults();
        $int = fn ($v) => ($v === null || $v === '') ? null : max(0, (int) $v);

        $out = array_merge($d, array_intersect_key($in, $d));
        $out['name']         = filled($out['name']) ? trim((string) $out['name']) : null;
        $out['min_score']    = ($out['min_score'] === null || $out['min_score'] === '') ? null : (float) $out['min_score'];
        $out['new_percent']  = ($out['new_percent'] === null || $out['new_percent'] === '') ? null : min(100, max(0, (int) $out['new_percent']));
        $out['basis_new']    = array_key_exists($out['basis_new'], self::BASES) ? $out['basis_new'] : 'score';
        $out['basis_old']    = ($out['basis_old'] && array_key_exists($out['basis_old'], self::BASES)) ? $out['basis_old'] : null;
        $out['seats_male']   = $int($out['seats_male']);
        $out['seats_female'] = $int($out['seats_female']);
        $out['spillover']    = (bool) $out['spillover'];
        $out['college_quotas'] = array_map(fn ($v) => min(100, max(0, (int) $v)),
            array_filter((array) $out['college_quotas'], fn ($v) => $v !== null && $v !== ''));
        $out['payment_days'] = max(1, (int) $out['payment_days']);
        return $out;
    }

    // ───────────────────────── التقييم ─────────────────────────

    /** حساب نقاط طلب واحد حسب المعايير الفعّالة المنطبقة على فئته (جديد / قديم) */
    public function evaluate(Application $app, Collection $criteria): array
    {
        $data = $app->form_data ?? [];
        $kind = $app->kind();
        $score = 0.0;
        $breakdown = [];
        $failed = [];

        foreach ($criteria as $c) {
            if (!$c->appliesToKind($kind)) {
                continue;
            }
            [$passed, $points] = $c->evaluate($data[$c->field_key] ?? null);
            if ($c->is_mandatory && !$passed) {
                $failed[] = $c->name;
            }
            $score += $points;
            $breakdown[] = [
                'id' => $c->id, 'name' => $c->name, 'passed' => $passed,
                'mandatory' => $c->is_mandatory, 'points' => round($points, 2),
            ];
        }

        return ['score' => round($score, 2), 'breakdown' => $breakdown, 'failed' => $failed];
    }

    // ───────────────────────── التشغيل ─────────────────────────

    /**
     * جولة قبول:
     *  - تُقيَّم الطلبات المُرسَلة + المنتظرون الذين قرارهم "تلقائي" (القرارات اليدوية لا تُمَس)
     *  - من لم يحقق شرطاً إلزامياً (أو قلّ عن الحد الأدنى) ⇒ مرفوض
     *  - المقاعد المتاحة تُوزَّع على الجدد/القدامى حسب النسبة، وكل فئة تُرتَّب بأساسها
     *  - الباقي ⇒ قائمة انتظار مرتبة داخل كل فئة
     *
     * @return array{rows: array, summary: array, settings: array, round: ?AdmissionRound}
     */
    public function run(bool $apply, array $settings = [], ?int $adminId = null): array
    {
        $st = self::normalize($settings);
        $criteria = AcceptanceCriterion::where('is_active', true)->get();

        $apps = Application::with('student')
            ->where(fn ($q) => $q->where('status', 'submitted')
                ->orWhere(fn ($w) => $w->where('status', 'waitlisted')->where('decision_source', '!=', 'manual')))
            ->get();

        $rows = [];
        $pool = ['male' => [], 'female' => []];

        foreach ($apps as $app) {
            $gender = $app->student?->gender;
            $kind   = $app->kind();
            $ev     = $this->evaluate($app, $criteria);
            $row = ['app' => $app, 'kind' => $kind, 'score' => $ev['score'], 'breakdown' => $ev['breakdown'],
                    'status' => null, 'reason' => null, 'position' => null];

            if (!in_array($gender, ['male', 'female'], true)) {
                $row['status']  = $app->status;
                $row['reason']  = 'جنس الطالب غير محدد، لا يمكن قبوله';
                $row['skipped'] = true;
            } elseif ($ev['failed']) {
                $row['status'] = 'rejected';
                $row['reason'] = 'لم يحقق الشروط الإلزامية: ' . implode('، ', $ev['failed']);
            } elseif ($st['min_score'] !== null && $this->basisFor($kind, $st) === 'score' && $ev['score'] < $st['min_score']) {
                $row['status'] = 'rejected';
                $row['reason'] = "النقاط ({$ev['score']}) أقل من الحد الأدنى ({$st['min_score']})";
            } else {
                $pool[$gender][] = $row;
                continue;
            }
            $rows[] = $row;
        }

        $summary = [];
        foreach ($pool as $gender => $list) {
            [$placed, $summary[$gender]] = $this->allocate($gender, $list, $st);
            array_push($rows, ...$placed);
        }

        $summary['rejected']      = count(array_filter($rows, fn ($r) => $r['status'] === 'rejected'));
        $summary['rejected_kind'] = [
            'new' => count(array_filter($rows, fn ($r) => $r['status'] === 'rejected' && $r['kind'] === 'new')),
            'old' => count(array_filter($rows, fn ($r) => $r['status'] === 'rejected' && $r['kind'] === 'old')),
        ];

        usort($rows, fn ($a, $b) => $b['score'] <=> $a['score']);

        $round = null;
        if ($apply) {
            $round = DB::transaction(function () use ($rows, $adminId, $st, $summary) {
                foreach ($rows as $r) {
                    if (!empty($r['skipped'])) {
                        continue;
                    }
                    $r['app']->update([
                        'score'             => $r['score'],
                        'score_breakdown'   => $r['breakdown'],
                        'status'            => $r['status'],
                        // مواضع مؤقتة بعد المنتظرين اليدويين، ثم يعاد ترقيمها 1..n
                        'waitlist_position' => $r['position'] ? 100000 + $r['position'] : null,
                        'payment_due_at'    => $r['status'] === 'pending_payment' ? now()->addDays($st['payment_days']) : null,
                        'rejection_reason'  => $r['status'] === 'rejected' ? $r['reason'] : null,
                        'reviewed_by'       => $adminId,
                        'reviewed_at'       => now(),
                    ]);
                }
                foreach (['male', 'female'] as $g) {
                    $this->distribution->renumberWaitlist($g);
                }

                return AdmissionRound::create([
                    'name'       => $st['name'] ?: 'جولة قبول ' . now()->format('Y-m-d H:i'),
                    'settings'   => $st,
                    'summary'    => $summary,
                    'created_by' => $adminId,
                ]);
            });
        }

        return ['rows' => $rows, 'summary' => $summary, 'settings' => $st, 'round' => $round];
    }

    // ───────────────────────── مساعدات ─────────────────────────

    private function basisFor(?string $kind, array $st): string
    {
        if ($st['new_percent'] === null) {
            return $st['basis_new'];
        }
        return $kind === 'new' ? $st['basis_new'] : ($st['basis_old'] ?? $st['basis_new']);
    }

    /** يوزّع مجموعة جنس واحد على: مقبول / انتظار، ويرجع [الصفوف, الملخص] */
    private function allocate(string $gender, array $list, array $st): array
    {
        $capacity = $this->distribution->capacity($gender);
        $limit    = $st["seats_{$gender}"];
        $seats    = $limit === null ? $capacity : min($capacity, $limit);
        $quota    = $st['new_percent'] !== null;
        // المقاعد المتبقية لكل كلية لها نسبة محددة
        $caps     = array_map(fn ($pct) => (int) round($seats * $pct / 100), $st['college_quotas']);

        $accepted = [];   // صفوف مقبولة
        $waiting  = [];   // صفوف انتظار بترتيبها

        if ($quota) {
            // بدون نوع محدد ⇒ تُحتسب ضمن القدامى
            $groups = ['new' => [], 'old' => []];
            foreach ($list as $r) {
                $groups[$r['kind'] === 'new' ? 'new' : 'old'][] = $r;
            }
            foreach ($groups as $k => $g) {
                $groups[$k] = $this->rank($g, $k === 'new' ? $st['basis_new'] : ($st['basis_old'] ?? $st['basis_new']));
            }

            $newSeats = (int) round($seats * $st['new_percent'] / 100);
            foreach (['new' => $newSeats, 'old' => $seats - $newSeats] as $k => $n) {
                [$taken, $groups[$k]] = $this->take($groups[$k], $n, $caps);
                array_push($accepted, ...$taken);
            }
            if ($st['spillover']) {
                foreach (['new', 'old'] as $k) {
                    [$taken, $groups[$k]] = $this->take($groups[$k], $seats - count($accepted), $caps);
                    array_push($accepted, ...$taken);
                }
            }
            $waiting = array_merge($groups['new'], $groups['old']);
        } else {
            [$accepted, $waiting] = $this->take($this->rank($list, $st['basis_new']), $seats, $caps);
        }

        // مقاعد لم تملأها الكليات المحددة النسبة: تُمنح للأعلى ترتيباً من أي كلية
        if ($caps && $st['spillover']) {
            [$extra, $waiting] = $this->take($waiting, $seats - count($accepted));
            array_push($accepted, ...$extra);
        }

        $placed = [];
        $by = ['new' => ['accepted' => 0, 'waitlisted' => 0], 'old' => ['accepted' => 0, 'waitlisted' => 0], 'unknown' => ['accepted' => 0, 'waitlisted' => 0]];

        foreach ($accepted as $r) {
            $r['status'] = 'pending_payment';
            $by[$r['kind'] ?? 'unknown']['accepted']++;
            $placed[] = $r;
        }
        $pos = [];
        foreach ($waiting as $r) {
            $key = $r['kind'] ?? 'unknown';
            $r['status']   = 'waitlisted';
            $r['position'] = $pos[$key] = ($pos[$key] ?? 0) + 1;
            $by[$key]['waitlisted']++;
            $placed[] = $r;
        }

        return [$placed, [
            'pool'       => count($list),
            'capacity'   => $capacity,
            'seats'      => $seats,
            'accepted'   => count($accepted),
            'waitlisted' => count($waiting),
            'by_kind'    => $by,
        ]];
    }

    /**
     * يأخذ أول $n صفاً بالترتيب مع احترام سقف كل كلية ($caps يُنقَص مع كل قبول).
     * @return array{0: array, 1: array} [المقبولون, الباقون بترتيبهم]
     */
    private function take(array $rows, int $n, array &$caps = []): array
    {
        $taken = $rest = [];
        foreach ($rows as $r) {
            $college = trim((string) ($r['app']->form_data['college'] ?? ''));
            $capped  = array_key_exists($college, $caps);
            if (count($taken) >= $n || ($capped && $caps[$college] <= 0)) {
                $rest[] = $r;
                continue;
            }
            if ($capped) {
                $caps[$college]--;
            }
            $taken[] = $r;
        }
        return [$taken, $rest];
    }

    private function rank(array $rows, string $basis): array
    {
        $ts = fn ($r) => $r['app']->submitted_at?->timestamp ?? PHP_INT_MAX;

        if ($basis === 'random') {
            shuffle($rows);
            return $rows;
        }
        usort($rows, $basis === 'first_come'
            ? fn ($a, $b) => [$ts($a), $a['app']->id] <=> [$ts($b), $b['app']->id]
            : fn ($a, $b) => [$b['score'], $ts($a), $a['app']->id] <=> [$a['score'], $ts($b), $b['app']->id]);
        return $rows;
    }
}
