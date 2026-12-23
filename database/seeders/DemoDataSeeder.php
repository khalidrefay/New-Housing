<?php

namespace Database\Seeders;

use App\Models\AcceptanceCriterion;
use App\Models\Apartment;
use App\Models\Application;
use App\Models\Bed;
use App\Models\Branch;
use App\Models\Building;
use App\Models\Complaint;
use App\Models\Floor;
use App\Models\HousingSeason;
use App\Models\Payment;
use App\Models\Room;
use App\Models\User;
use App\Services\AcceptanceEngine;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * بيانات تجريبية: 600 طالب موزعين على الفروع الثلاثة (ذكور وإناث)
 * بين مقيمين (دفعوا وسُكِّنوا) / دفعوا ولم يُسكَّنوا / لم يدفعوا / رفعوا إيصالاً / قائمة انتظار / مُرسَلة / مرفوضة.
 *
 * التشغيل:   php artisan db:seed --class=DemoDataSeeder
 * إعادة التشغيل آمنة: تُحذف بيانات الطلاب التجريبية السابقة (بريدها @demo.test) وتُنشأ من جديد.
 * كلمة مرور كل الطلاب التجريبيين: Student@123
 *
 * لا تُشغَّل ضمن DatabaseSeeder عمداً حتى لا تصل لبيئة حقيقية.
 */
class DemoDataSeeder extends Seeder
{
    private const PASSWORD = 'Student@123';

    /** عدد الطلاب لكل (فرع × جنس) → 3 فروع × 2 × 100 = 600 */
    private const PER_GROUP = 100;

    /** توزيع الحالات داخل كل مجموعة من 100 */
    private const DISTRIBUTION = [
        'resident'          => 40, // دفع + مُسكَّن
        'paid_unplaced'     => 10, // دفع ولم يُسكَّن بعد
        'unpaid'            => 8,  // قُبل ولم يدفع (نصفهم تجاوز المهلة)
        'receipt_uploaded'  => 6,  // رفع إيصالاً بانتظار تأكيد المالية
        'receipt_rejected'  => 2,  // إيصاله مرفوض
        'waitlisted'        => 14,
        'submitted'         => 15, // لم يُقيَّم بعد (لتجربة محرك القبول)
        'rejected'          => 5,
    ];

    private const MALE_NAMES   = ['محمد', 'أحمد', 'محمود', 'مصطفى', 'عمر', 'يوسف', 'خالد', 'إبراهيم', 'عبد الله', 'حسن', 'علي', 'كريم', 'طارق', 'ياسر', 'هاني', 'سامح', 'وليد', 'أسامة', 'إسلام', 'مروان', 'زياد', 'بلال', 'عمرو', 'شريف', 'ماجد'];
    private const FEMALE_NAMES = ['فاطمة', 'مريم', 'نور', 'سارة', 'هبة', 'آية', 'منى', 'ياسمين', 'دينا', 'رنا', 'ندى', 'سلمى', 'هدى', 'إسراء', 'أسماء', 'جميلة', 'رحاب', 'شيماء', 'نهى', 'ريم', 'لمياء', 'بسمة', 'علا', 'هالة', 'إيمان'];
    private const FAMILIES     = ['السيد', 'حسين', 'عبد الرحمن', 'الشريف', 'جمعة', 'فتحي', 'عيسى', 'النجار', 'الصاوي', 'مرسي', 'بدوي', 'زكي', 'عثمان', 'سلامة', 'رمضان', 'الجمل', 'شحاتة', 'منصور', 'غنيم', 'درويش'];
    private const COLLEGES     = ['الهندسة', 'الطب', 'العلوم', 'التجارة', 'الحاسبات والمعلومات', 'الصيدلة', 'الآداب', 'التربية', 'الحقوق', 'الزراعة'];
    private const DISEASES     = ['السكر', 'ضغط الدم', 'الربو', 'حساسية الصدر', 'أنيميا البحر المتوسط'];
    private const REJECT_WHY   = ['وثائق غير مكتملة', 'بيانات غير صحيحة', 'غير مستوفٍ لشروط السكن', 'مقيم بالقرب من الجامعة'];

    private string $hash;
    private int $seq = 0;
    private Carbon $now;

    public function run(): void
    {
        mt_srand(2026);   // نتائج ثابتة في كل تشغيل
        $this->now  = now();
        $this->hash = Hash::make(self::PASSWORD);

        $branches = Branch::orderBy('id')->get();
        if ($branches->isEmpty()) {
            $this->command->error('لا توجد فروع. شغّل أولاً: php artisan db:seed');
            return;
        }

        $this->cleanup();

        $season   = HousingSeason::firstOrCreate(
            ['name' => '2026/2027'],
            ['year' => 2026, 'fee_amount' => 3500, 'is_active' => true,
             'apply_start' => $this->now->copy()->subDays(45)->toDateString(), 'apply_end' => $this->now->copy()->addDays(15)->toDateString()]
        );
        $criteria = AcceptanceCriterion::where('is_active', true)->get();
        $engine   = app(AcceptanceEngine::class);

        $report = [];

        DB::transaction(function () use ($branches, $season, $criteria, $engine, &$report) {
            foreach ($branches as $branch) {
                $admin = User::where('email', "housing.{$branch->slug}@housing.edu")->first();
                $sup   = User::where('email', "supervisor.{$branch->slug}@housing.edu")->first();

                foreach (['male' => 'ذكور', 'female' => 'إناث'] as $gender => $label) {
                    $building = $this->building($branch, $gender, $label, $sup);
                    $beds     = $this->freeBeds($building);
                    $placed   = [];
                    $waitPos  = ['new' => 0, 'old' => 0];
                    $stats    = array_fill_keys(array_keys(self::DISTRIBUTION), 0);

                    foreach ($this->plan() as $state) {
                        $kind    = mt_rand(1, 100) <= ($state === 'resident' ? 35 : 50) ? 'new' : 'old';
                        $student = $this->student($branch, $gender, $kind);
                        $app     = $this->application($student, $branch, $season, $kind);

                        if ($state !== 'submitted') {
                            $ev = $engine->evaluate($app, $criteria);
                            $app->score = $ev['score'];
                            $app->score_breakdown = $ev['breakdown'];
                        }

                        match ($state) {
                            'resident'         => $this->resident($app, $student, $season, $admin, array_shift($beds), $placed),
                            'paid_unplaced'    => $this->paidUnplaced($app, $season, $admin),
                            'unpaid'           => $this->unpaid($app, $season, $stats['unpaid']),
                            'receipt_uploaded' => $this->receipt($app, $season, 'receipt_uploaded'),
                            'receipt_rejected' => $this->receipt($app, $season, 'rejected'),
                            'waitlisted'       => $this->waitlisted($app, $kind, $waitPos),
                            'rejected'         => $this->rejected($app),
                            default            => $app->save(),
                        };
                        $stats[$state]++;
                    }

                    Room::whereIn('id', array_unique($placed))->get()->each->refreshStatus();
                    $this->attendanceAndComplaints($building, $sup);
                    $report[] = [$branch->name, $label, ...array_values($stats)];
                }
            }
        });

        $this->command->info('');
        $this->command->info('تم إنشاء ' . User::where('email', 'like', '%@demo.test')->count() . ' طالب تجريبي (كلمة المرور: ' . self::PASSWORD . ')');
        $this->command->table(
            ['الفرع', 'الجنس', 'مقيم', 'دفع/لم يُسكَّن', 'لم يدفع', 'إيصال مرفوع', 'إيصال مرفوض', 'انتظار', 'مُرسَل', 'مرفوض'],
            $report
        );
        $this->command->info('جرّب: /admin/applications  ·  /admin/waitlist  ·  /admin/payments  ·  /admin/acceptance-criteria/run');
    }

    // ───────────────────────── الإعداد ─────────────────────────

    private function cleanup(): void
    {
        // الحذف يمسح الطلبات والمدفوعات والحضور والشكاوى (cascade) ويفرّغ الأسرّة (null on delete)
        if (User::where('email', 'like', '%@demo.test')->delete()) {
            Room::all()->each->refreshStatus();
        }
    }

    /** ترتيب مخلوط لحالات المجموعة الواحدة */
    private function plan(): array
    {
        $states = [];
        foreach (self::DISTRIBUTION as $state => $n) {
            array_push($states, ...array_fill(0, $n, $state));
        }
        shuffle($states);
        return $states;
    }

    private function building(Branch $branch, string $gender, string $label, ?User $supervisor): Building
    {
        $name = "عمارة {$label} — {$branch->name} (تجريبية)";
        $b = Building::where('branch_id', $branch->id)->where('name', $name)->first();
        if ($b) {
            return $b;
        }

        $b = Building::create([
            'branch_id' => $branch->id, 'name' => $name, 'gender' => $gender,
            'floors_count' => 4, 'supervisor_id' => $supervisor?->id,
        ]);
        // 4 أدوار × 4 شقق × 3 غرف مزدوجة = 96 سريراً
        for ($f = 1; $f <= 4; $f++) {
            $floor = Floor::create(['building_id' => $b->id, 'floor_number' => $f]);
            for ($a = 1; $a <= 4; $a++) {
                $apt = Apartment::create(['floor_id' => $floor->id, 'apartment_number' => sprintf('%d%02d', $f, $a)]);
                foreach (['A', 'B', 'C'] as $r) {
                    $room = Room::create(['apartment_id' => $apt->id, 'room_number' => $r, 'type' => 'double', 'status' => 'available']);
                    foreach ([1, 2] as $n) {
                        Bed::create(['room_id' => $room->id, 'bed_number' => $n]);
                    }
                }
            }
        }
        return $b;
    }

    /** الأسرّة الفارغة مرتبة (دور ← شقة ← غرفة ← سرير) */
    private function freeBeds(Building $building): array
    {
        return Bed::query()
            ->join('rooms', 'rooms.id', '=', 'beds.room_id')
            ->join('apartments', 'apartments.id', '=', 'rooms.apartment_id')
            ->join('floors', 'floors.id', '=', 'apartments.floor_id')
            ->where('floors.building_id', $building->id)->whereNull('beds.user_id')
            ->orderBy('floors.floor_number')->orderBy('apartments.apartment_number')->orderBy('rooms.room_number')->orderBy('beds.bed_number')
            ->select('beds.*')->get()->all();
    }

    // ───────────────────────── إنشاء السجلات ─────────────────────────

    private function student(Branch $branch, string $gender, string $kind): User
    {
        $this->seq++;
        $first  = $this->pick($gender === 'male' ? self::MALE_NAMES : self::FEMALE_NAMES);
        $father = $this->pick(self::MALE_NAMES);

        return User::create([
            'branch_id' => $branch->id,
            'name'      => "{$first} {$father} " . $this->pick(self::FAMILIES),
            'email'     => sprintf('s%04d@demo.test', $this->seq),
            'password'  => $this->hash,
            'gender'    => $gender,
            'phone'     => '01' . $this->pick([0, 1, 2, 5]) . str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT),
            'is_active' => true,
        ]);
    }

    private function application(User $student, Branch $branch, HousingSeason $season, string $kind): Application
    {
        $new = $kind === 'new';
        $hs  = mt_rand(650, 995) / 10;                         // نسبة الثانوية للجدد
        $gpa = $new ? null : round(2 + mt_rand(0, 200) / 100, 2);   // الجديد ليس له GPA بعد

        $app = new Application([
            'branch_id'         => $branch->id,
            'user_id'           => $student->id,
            'housing_season_id' => $season->id,
            'applicant_type'    => $kind,
            'decision_source'   => 'auto',
            'status'            => 'submitted',
            'submitted_at'      => $this->now->copy()->subMinutes(mt_rand(60, 40 * 24 * 60)),
            'form_data'         => [
                'student_type'     => $kind,
                'national_id'      => '3' . str_pad((string) mt_rand(0, 9999999999999), 13, '0', STR_PAD_LEFT),
                'student_code'     => sprintf('S%d%05d', 2026, $this->seq),
                'college'          => $this->pick(self::COLLEGES),
                'level'            => $new ? 1 : mt_rand(2, 4),
                'gpa'              => $gpa,
                'high_school_percent' => $new ? $hs : null,
                'governorate'      => $this->pick(config('housing.governorates')),
                'distance_km'      => mt_rand(30, 900),
                'family_income'    => mt_rand(20, 250) * 100,
                'chronic_diseases' => mt_rand(1, 100) <= 8 ? $this->pick(self::DISEASES) : '',
                'is_orphan'        => mt_rand(1, 100) <= 6,
                'has_disability'   => mt_rand(1, 100) <= 4,
            ],
        ]);
        // الجديد: نسبة ثانوية فقط (بلا GPA) — والقديم: GPA فقط
        $fd = $app->form_data;
        unset($fd[$new ? 'gpa' : 'high_school_percent']);
        $app->form_data = $fd;
        $app->save();
        return $app;
    }

    private function review(Application $app, ?User $admin, string $status): void
    {
        $app->status      = $status;
        $app->reviewed_by = $admin?->id;
        $app->reviewed_at = $this->now->copy()->subDays(mt_rand(1, 20));
    }

    private function payment(Application $app, HousingSeason $season, string $status, array $extra = []): Payment
    {
        return Payment::create(array_merge([
            'application_id' => $app->id,
            'amount'         => $season->fee_amount,
            'method'         => 'manual',
            'status'         => $status,
        ], $extra));
    }

    private function resident(Application $app, User $student, HousingSeason $season, ?User $admin, ?Bed $bed, array &$placed): void
    {
        $this->review($app, $admin, 'accepted');
        $app->save();

        $online = mt_rand(0, 1) === 1;
        $this->payment($app, $season, 'confirmed', [
            'method'         => $online ? 'online' : 'manual',
            'transaction_id' => $online ? 'TXN' . mt_rand(100000, 999999) : null,
            'confirmed_by'   => $online ? null : $admin?->id,
            'confirmed_at'   => $this->now->copy()->subDays(mt_rand(1, 15)),
        ]);

        if ($bed) {
            $bed->update(['user_id' => $student->id]);
            $placed[] = $bed->room_id;
        }
    }

    private function paidUnplaced(Application $app, HousingSeason $season, ?User $admin): void
    {
        $this->review($app, $admin, 'payment_confirmed');
        $app->save();
        $this->payment($app, $season, 'confirmed', ['confirmed_by' => $admin?->id, 'confirmed_at' => $this->now->copy()->subDays(mt_rand(0, 5))]);
    }

    private function unpaid(Application $app, HousingSeason $season, int $i): void
    {
        $this->review($app, null, 'pending_payment');
        // نصفهم تجاوز المهلة (يظهرون في "المتأخرون في الدفع")
        $app->payment_due_at = $i % 2 === 0 ? $this->now->copy()->subDays(mt_rand(1, 4)) : $this->now->copy()->addDays(mt_rand(1, 3));
        $app->save();
        $this->payment($app, $season, 'pending');
    }

    private function receipt(Application $app, HousingSeason $season, string $paymentStatus): void
    {
        $this->review($app, null, 'pending_payment');
        $app->payment_due_at = $this->now->copy()->addDays(mt_rand(1, 3));
        $app->save();
        $this->payment($app, $season, $paymentStatus, [
            'receipt_path'     => "receipts/demo-{$app->id}.jpg",
            'rejection_reason' => $paymentStatus === 'rejected' ? 'الإيصال غير واضح، يرجى رفع صورة أوضح' : null,
        ]);
    }

    private function waitlisted(Application $app, string $kind, array &$pos): void
    {
        $this->review($app, null, 'waitlisted');
        $app->waitlist_position = ++$pos[$kind];
        $app->save();
    }

    private function rejected(Application $app): void
    {
        $this->review($app, null, 'rejected');
        $app->rejection_reason = $this->pick(self::REJECT_WHY);
        $app->decision_source  = mt_rand(0, 1) ? 'manual' : 'auto';
        $app->save();
    }

    // ───────────────────────── حضور وشكاوى للمقيمين ─────────────────────────

    private function attendanceAndComplaints(Building $building, ?User $supervisor): void
    {
        $residents = Bed::join('rooms', 'rooms.id', '=', 'beds.room_id')
            ->join('apartments', 'apartments.id', '=', 'rooms.apartment_id')
            ->join('floors', 'floors.id', '=', 'apartments.floor_id')
            ->where('floors.building_id', $building->id)->whereNotNull('beds.user_id')
            ->pluck('beds.user_id');

        if ($residents->isEmpty() || !$supervisor) {
            return;
        }

        // حضور آخر 7 أيام
        $rows = [];
        $ts   = $this->now->toDateTimeString();
        foreach ($residents as $uid) {
            for ($d = 0; $d < 7; $d++) {
                $roll = mt_rand(1, 100);
                $rows[] = [
                    'student_id' => $uid, 'building_id' => $building->id, 'recorded_by' => $supervisor->id,
                    'date' => $this->now->copy()->subDays($d)->toDateString(),
                    'status' => $roll <= 85 ? 'present' : ($roll <= 93 ? 'absent' : 'excused'),
                    'note' => null, 'created_at' => $ts, 'updated_at' => $ts,
                ];
            }
        }
        foreach (array_chunk($rows, 400) as $chunk) {
            DB::table('attendances')->insert($chunk);
        }

        // شكاوى
        $titles = [
            'electrical' => 'عطل في الإضاءة', 'plumbing' => 'تسريب مياه في الحمام', 'cleaning' => 'تراكم القمامة بالممر',
            'security'   => 'باب الشقة لا يُغلق جيداً', 'other' => 'ملاحظة عامة على الغرفة',
        ];
        foreach (range(1, 8) as $i) {
            $type = $this->pick(array_keys($titles));
            $status = $this->pick(['open', 'open', 'in_progress', 'closed', 'pending_feedback']);
            Complaint::create([
                'user_id' => $residents->random(), 'building_id' => $building->id, 'type' => $type,
                'title' => $titles[$type], 'body' => 'تفاصيل البلاغ: ' . $titles[$type] . ' — يرجى المعالجة في أقرب وقت.',
                'status' => $status, 'assigned_to' => $status === 'open' ? null : $supervisor->id,
                'closed_at' => $status === 'closed' ? $this->now->copy()->subDays(mt_rand(0, 5)) : null,
            ])->forceFill(['created_at' => $this->now->copy()->subDays(mt_rand(0, 20))])->save();
        }
    }

    private function pick(array $list): mixed
    {
        return $list[mt_rand(0, count($list) - 1)];
    }
}
