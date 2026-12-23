<?php
namespace App\Services;

use App\Models\AcceptanceCriterion;
use App\Models\AdmissionRound;
use App\Models\Application;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AcceptanceEngine
{
    /**
     * معايير ترتيب المتقدمين. الأدمن يختار منها قائمة مرتبة بالأولوية:
     * الأول يحسم، وعند التساوي ننتقل للثاني، وهكذا.
     */
    public const PRIORITIES = [
        'score'               => 'النقاط حسب معايير القبول (الأعلى أولاً)',
        'first_come'          => 'أسبقية التقديم (الأقدم أولاً)',
        'gpa'                 => 'المعدل التراكمي GPA (الأعلى أولاً)',
        'high_school_percent' => 'نسبة الثانوية العامة (الأعلى أولاً)',
        'distance_km'         => 'المسافة عن السكن الأصلي (الأبعد أولاً)',
        'family_income'       => 'دخل الأسرة (الأقل أولاً)',
        'random'              => 'قرعة عشوائية (للفصل بين المتساوين)',
    ];

    /** حقول رقمية في form_data: [اتجاه الترتيب: -1 تنازلي، 1 تصاعدي] */
    private const NUMERIC_KEYS = ['gpa' => -1, 'high_school_percent' => -1, 'distance_km' => -1, 'family_income' => 1];
    public function __construct(private DistributionService $distribution) {}

    // ───────────────────────── الإعدادات ─────────────────────────

    public static function defaults(): array
    {
        return [
            'name'         => null,
            'min_score'    => null,   // يُطبَّق على الفئات المرتّبة بالنقاط فقط
            'new_percent'  => null,   // null = بدون حصص (الجميع في ترتيب واحد)
            'priority_new' => ['score', 'first_come'], // قائمة مرتبة بالأولوية (للجدد، وللجميع عند عدم وجود حصص)
            'priority_old' => null,   // null = نفس ترتيب الجدد
            'seats_male'   => null,   // null = كل المقاعد المتاحة
            'seats_female' => null,
            'spillover'    => true,   // المقاعد غير المستغلة في فئة تذهب للفئة الأخرى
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
        // توافق مع الجولات القديمة المحفوظة بـ basis_new/basis_old
        $legacy = fn ($b) => $b ? array_values(array_unique([$b, 'first_come'])) : null;
        $out['priority_new'] = self::cleanPriority($in['priority_new'] ?? $legacy($in['basis_new'] ?? null)) ?? $d['priority_new'];
        $out['priority_old'] = self::cleanPriority($in['priority_old'] ?? $legacy($in['basis_old'] ?? null));
        $out['seats_male']   = $int($out['seats_male']);
        $out['seats_female'] = $int($out['seats_female']);
        $out['spillover']    = (bool) $out['spillover'];
        $out['payment_days'] = max(1, (int) $out['payment_days']);
        return $out;
    }

    /** يُبقي المفاتيح الصحيحة فقط بلا تكرار وبنفس الترتيب؛ null إن لم يبقَ شيء */
    private static function cleanPriority(mixed $list): ?array
    {
        if (!is_array($list)) {
            return null;
        }
        $clean = array_values(array_unique(array_filter($list, fn ($k) => is_string($k) && array_key_exists($k, self::PRIORITIES))));
        return $clean ?: null;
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
            } elseif ($st['min_score'] !== null && in_array('score', $this->priorityFor($kind, $st), true) && $ev['score'] < $st['min_score']) {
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

    /** قائمة الأولويات المطبّقة على فئة معيّنة */
    private function priorityFor(?string $kind, array $st): array
    {
        if ($st['new_percent'] === null || $kind === 'new') {
            return $st['priority_new'];
        }
        return $st['priority_old'] ?? $st['priority_new'];
    }
    /** يوزّع مجموعة جنس واحد على: مقبول / انتظار، ويرجع [الصفوف, الملخص] */
    private function allocate(string $gender, array $list, array $st): array
    {
        $capacity = $this->distribution->capacity($gender);
        $limit    = $st["seats_{$gender}"];
        $seats    = $limit === null ? $capacity : min($capacity, $limit);
        $quota    = $st['new_percent'] !== null;

        $accepted = [];   // صفوف مقبولة
        $waiting  = [];   // صفوف انتظار بترتيبها

        if ($quota) {
            // بدون نوع محدد ⇒ تُحتسب ضمن القدامى
            $groups = ['new' => [], 'old' => []];
            foreach ($list as $r) {
                $groups[$r['kind'] === 'new' ? 'new' : 'old'][] = $r;
            }
            foreach ($groups as $k => $g) {
                $groups[$k] = $this->rank($g, $this->priorityFor($k, $st));
            }

            $newSeats = (int) round($seats * $st['new_percent'] / 100);
            $take = [
                'new' => min($newSeats, count($groups['new'])),
                'old' => min($seats - $newSeats, count($groups['old'])),
            ];
            if ($st['spillover']) {
                $left = $seats - $take['new'] - $take['old'];
                foreach (['new', 'old'] as $k) {
                    $give = min($left, count($groups[$k]) - $take[$k]);
                    $take[$k] += $give;
                    $left     -= $give;
                }
            }
            foreach ($groups as $k => $g) {
                array_push($accepted, ...array_slice($g, 0, $take[$k]));
                array_push($waiting, ...array_slice($g, $take[$k]));
            }
        } else {
            $ranked   = $this->rank($list, $st['priority_new']);
            $accepted = array_slice($ranked, 0, $seats);
            $waiting  = array_slice($ranked, $seats);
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

    /** يرتّب الصفوف حسب قائمة أولويات: الأول يحسم، وعند التساوي الذي يليه... وأخيراً رقم الطلب */
    private function rank(array $rows, array $priority): array
    {
        $rows = array_map(fn ($r) => $r + ['_rnd' => mt_rand()], $rows);

        // قيمة المقارنة لصف ولمفتاح: الأصغر هو الأفضل. القيم الناقصة تأتي في الآخر.
        $value = function (array $r, string $key): float|int {
            return match (true) {
                $key === 'score'      => -$r['score'],
                $key === 'first_come' => $r['app']->submitted_at?->timestamp ?? PHP_INT_MAX,
                $key === 'random'     => $r['_rnd'],
                isset(self::NUMERIC_KEYS[$key]) => is_numeric($v = $r['app']->form_data[$key] ?? null)
                    ? self::NUMERIC_KEYS[$key] * (float) $v
                    : PHP_INT_MAX,
                default => 0,
            };
        };

        usort($rows, function ($a, $b) use ($priority, $value) {
            foreach ($priority as $key) {
                if (($c = $value($a, $key) <=> $value($b, $key)) !== 0) {
                    return $c;
                }
            }
            return $a['app']->id <=> $b['app']->id;
        });

        return $rows;
    }
}