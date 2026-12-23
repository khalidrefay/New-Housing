<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Attendance;
use App\Models\Bed;
use App\Models\BedAssignment;
use App\Models\Building;
use App\Models\Complaint;
use App\Models\FormField;
use App\Models\HousingSeason;
use App\Models\Payment;
use App\Models\Room;
use App\Models\User;
use App\Notifications\AccountCreatedNotification;
use App\Notifications\MonthlyReportNotification;
use App\Notifications\SystemNotification;
use App\Services\AcceptanceEngine;
use App\Services\DistributionService;
use App\Services\ReportService;
use Illuminate\Support\Facades\Notification;
use Tests\HousingTestCase;

class AdminTest extends HousingTestCase
{
    public function test_all_staff_pages_render(): void
    {
        $student = $this->student();
        $building = $this->building();
        $this->house($student, $building);
        $app = $this->application($student, 'accepted');
        Payment::create(['application_id' => $app->id, 'amount' => 3000, 'method' => 'manual', 'status' => 'confirmed']);

        $this->actingAs($this->staff('housing'));
        foreach (['dashboard', 'applications', "applications/{$app->id}", 'waitlist', 'payments', 'form-fields', 'form-fields/create', 'reports', 'buildings', 'buildings/create',
            "buildings/{$building->id}", 'acceptance-criteria', 'acceptance-criteria/run', 'distribution', 'distribution/manual', 'complaints', 'seasons', 'attendance'] as $p) {
            $this->get("/admin/{$p}")->assertOk();
        }
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/audits')->assertForbidden();
        $this->get('/admin/seasons/create')->assertForbidden();
        $this->get('/notifications')->assertOk();

        $this->actingAs($this->staff('superadmin'));
        foreach (['users', 'users/create', "users/{$student->id}/edit", 'users/' . $this->staff('supervisor')->id . '/edit', 'audits', 'seasons/create',
            'seasons/' . HousingSeason::active()->id . '/edit', 'reports'] as $p) {
            $this->get("/admin/{$p}")->assertOk();
        }

        $this->actingAs($this->staff('supervisor'));
        foreach (['dashboard', 'students', 'attendance', 'attendance/monthly', 'complaints', 'complaints/create', 'reports/monthly'] as $p) {
            $this->get("/supervisor/{$p}")->assertOk();
        }
        $this->get('/supervisor/students')->assertSee($student->name)->assertSee($student->phone);
        $this->get('/notifications')->assertOk();
    }

    public function test_reports_render_and_export_in_both_formats(): void
    {
        $student = $this->student(['name' => '=SUM(A1:A9)']);   // محاولة حقن معادلة
        $building = $this->building();
        $this->house($student, $building);
        $app = $this->application($student, 'accepted');
        Payment::create(['application_id' => $app->id, 'amount' => 3000, 'method' => 'manual', 'status' => 'confirmed']);
        Attendance::create(['student_id' => $student->id, 'building_id' => $building->id, 'date' => today(), 'status' => 'absent', 'recorded_by' => $building->supervisor_id]);
        Complaint::create(['user_id' => $student->id, 'building_id' => $building->id, 'type' => 'other', 'title' => 'عنوان', 'body' => 'b', 'status' => 'open']);

        $this->actingAs($this->staff('housing'));
        foreach (array_keys(ReportService::REPORTS) as $key) {
            $this->get("/admin/reports?report={$key}")->assertOk();
            foreach (['xlsx' => 'PK', 'pdf' => '%PDF'] as $format => $magic) {
                $res = $this->get("/admin/reports/export?report={$key}&format={$format}")->assertOk();
                $body = $format === 'xlsx' ? file_get_contents($res->baseResponse->getFile()->getPathname()) : $res->getContent();
                $this->assertStringStartsWith($magic, $body);
            }
        }

        $res  = $this->get('/admin/reports/export?report=absences&format=xlsx');
        $cell = \PhpOffice\PhpSpreadsheet\IOFactory::load($res->baseResponse->getFile()->getPathname())->getActiveSheet()->getCell('A2');
        $this->assertSame(['=SUM(A1:A9)', 's'], [$cell->getValue(), $cell->getDataType()]);

        $this->actingAs($this->staff('supervisor'));
        $this->get('/supervisor/reports/export?format=pdf')->assertOk();
        $this->get('/supervisor/reports/export?format=xlsx')->assertOk();
        $other = $this->building(1, ['name' => 'أخرى', 'supervisor_id' => null]);
        $this->get("/supervisor/reports/export?format=xlsx&building_id={$other->id}")->assertForbidden();
    }

    public function test_monthly_report_is_sent_to_supervisors_with_buildings(): void
    {
        $this->building();
        $this->artisan('reports:send-monthly')->assertSuccessful();
        Notification::assertSentTo($this->staff('supervisor'), MonthlyReportNotification::class);
        Notification::assertNotSentTo($this->staff('supervisor', 'sedr'), MonthlyReportNotification::class);
        $mail = (new MonthlyReportNotification(now()->format('Y-m')))->toMail($this->staff('supervisor'));
        $this->assertStringStartsWith('%PDF', $mail->rawAttachments[0]['data']);
    }

    public function test_college_quota_caps_admission_and_spillover_fills_the_rest(): void
    {
        $this->building(2);   // 4 مقاعد
        foreach ([['الطب', 4], ['الطب', 3.9], ['الطب', 3.8], ['الهندسة', 2], ['الهندسة', 1]] as [$college, $gpa]) {
            $this->application($this->student(), 'submitted', ['form_data' => ['college' => $college, 'gpa' => $gpa]]);
        }
        $count = function (array $settings) {
            $rows = collect(app(AcceptanceEngine::class)->run(false, $settings)['rows'])->where('status', 'pending_payment');
            return $rows->countBy(fn ($r) => $r['app']->form_data['college'])->all();
        };
        $this->assertSame(['الطب' => 3, 'الهندسة' => 1], $count([]));
        $this->assertSame(['الطب' => 2, 'الهندسة' => 2], $count(['college_quotas' => ['الطب' => 50]]));
        $this->assertSame(['الطب' => 1, 'الهندسة' => 2], $count(['college_quotas' => ['الطب' => 25], 'spillover' => false]));
        $this->assertSame(['الطب' => 2, 'الهندسة' => 2], $count(['college_quotas' => ['الطب' => 25], 'spillover' => true]));

        $this->actingAs($this->staff('housing'));
        $post = ['mode' => 'apply', 'basis_new' => 'score', 'payment_days' => 3];
        $this->post('/admin/acceptance-criteria/run', $post + ['college_quotas' => ['الطب' => 60, 'الهندسة' => 50]])->assertSessionHasErrors('college_quotas');
        $this->post('/admin/acceptance-criteria/run', $post + ['college_quotas' => ['الطب' => 50, 'الهندسة' => null]])->assertOk();
        $this->assertSame(4, Application::where('status', 'pending_payment')->count());
        Notification::assertSentTimes(SystemNotification::class, 5);
        $this->get('/admin/acceptance-criteria/run')->assertOk()->assertSee('الطب 50%');
    }

    public function test_stay_history_follows_every_move(): void
    {
        $student = $this->student();
        $this->building(2);
        $app = $this->application($student, 'payment_confirmed');
        $service = app(DistributionService::class);
        $service->distribute('random', false, true);
        $this->assertSame('accepted', $app->fresh()->status);
        $service->move($student, Bed::whereNull('user_id')->latest('id')->first()->id);
        $this->assertSame([1, 1], [BedAssignment::whereNull('released_at')->count(), BedAssignment::whereNotNull('released_at')->count()]);

        $report = app(ReportService::class)->supervisorMonthly(Building::all(), now()->format('Y-m'));
        $this->assertCount(3, $report['tables'][3]['rows']);   // وصول + مغادرة + وصول
    }

    public function test_maintenance_room_is_skipped_and_survives_bed_changes(): void
    {
        $student = $this->student();
        $bed = $this->house($student, $this->building(1));
        $this->actingAs($this->staff('housing'))->patch("/admin/rooms/{$bed->room_id}/status", ['status' => 'maintenance'])->assertSessionHas('success');
        $this->assertCount(0, app(DistributionService::class)->freeBeds('male'));
        $bed->update(['user_id' => null]);
        $bed->room->fresh()->refreshStatus();
        $this->assertSame('maintenance', Room::find($bed->room_id)->status);
        $this->actingAs($this->staff('housing', 'sedr'))->patch("/admin/rooms/{$bed->room_id}/status", ['status' => 'available'])->assertNotFound();
        $this->actingAs($this->staff('housing'))->patch("/admin/rooms/{$bed->room_id}/status", ['status' => 'available']);
        $this->assertSame('available', Room::find($bed->room_id)->status);
    }

    public function test_other_branch_cannot_touch_housed_students(): void
    {
        $student = $this->student(['name' => 'ساكن الطور']);
        $this->house($student, $this->building());
        $this->actingAs($this->staff('housing', 'sedr'));
        $this->get('/admin/distribution/manual')->assertOk()->assertDontSee('ساكن الطور');
        $this->delete("/admin/distribution/remove/{$student->id}")->assertNotFound();
        $this->assertNotNull($student->bed()->first());
    }

    public function test_building_wizard_with_exact_single_room_count(): void
    {
        $this->actingAs($this->staff('housing'));
        $base = ['name' => 'ب', 'gender' => 'male', 'room_type' => 'count', 'floors' => [1 => [1 => 3, 2 => 2], 2 => [1 => 1]]];
        $this->post('/admin/buildings', $base + ['single_count' => 7])->assertSessionHasErrors('single_count');
        $this->post('/admin/buildings', $base + ['single_count' => 4])->assertSessionHasNoErrors();
        $this->assertSame([4, 2, 8], [Room::where('type', 'single')->count(), Room::where('type', 'double')->count(), Bed::count()]);
    }

    public function test_supervisor_account_gets_credentials_and_only_own_branch_buildings(): void
    {
        $mine = $this->building();
        $foreign = $this->building(1, ['branch_id' => $this->staff('housing', 'sedr')->branch_id, 'supervisor_id' => null]);
        $this->actingAs($this->staff('superadmin'))->post('/admin/users', [
            'name' => 'مشرف جديد', 'email' => 'new@housing.edu', 'gender' => 'male', 'role' => 'supervisor', 'branch_id' => $this->tur->id,
            'password' => 'secret123', 'password_confirmation' => 'secret123', 'building_ids' => [$mine->id, $foreign->id],
        ])->assertSessionHasNoErrors();
        $user = User::where('email', 'new@housing.edu')->first();
        Notification::assertSentTo($user, AccountCreatedNotification::class, fn ($n) => $n->password === 'secret123');
        $this->assertSame($user->id, $mine->fresh()->supervisor_id);
        $this->assertNull($foreign->fresh()->supervisor_id);

        $this->put("/admin/users/{$user->id}", ['name' => 'مشرف', 'email' => 'new@housing.edu', 'role' => 'supervisor', 'branch_id' => $this->tur->id, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertNull($mine->fresh()->supervisor_id);
        $student = $this->student();
        $this->put("/admin/users/{$student->id}", ['name' => 'x', 'email' => $student->email, 'role' => 'super_admin'])->assertSessionHasErrors('role');
    }

    public function test_only_admin_edits_closed_attendance(): void
    {
        $student = $this->student();
        $building = $this->building();
        $this->house($student, $building);
        $payload = ['building_id' => $building->id, 'date' => today()->toDateString(), 'attendance' => [$student->id => ['status' => 'absent']]];
        $this->actingAs($this->staff('supervisor'))->post('/supervisor/attendance', $payload)->assertSessionHasNoErrors();
        $this->post('/supervisor/attendance', $payload)->assertSessionHasErrors();
        $att = Attendance::sole();
        $this->patch("/admin/attendance/{$att->id}", ['status' => 'excused'])->assertForbidden();
        $this->actingAs($this->staff('housing', 'sedr'))->patch("/admin/attendance/{$att->id}", ['status' => 'excused'])->assertNotFound();
        $this->actingAs($this->staff('housing'))->patch("/admin/attendance/{$att->id}", ['status' => 'excused', 'note' => 'سفر'])->assertSessionHas('success');
        $this->assertSame('excused', $att->fresh()->status);
    }

    public function test_seasons_keep_one_active_and_protect_history(): void
    {
        $old = HousingSeason::active();
        $this->application($this->student());
        $this->actingAs($this->staff('superadmin'));
        $this->post('/admin/seasons', ['name' => 'جديد', 'year' => 2027, 'fee_amount' => 4500, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertSame('جديد', HousingSeason::where('is_active', true)->sole()->name);
        $this->delete("/admin/seasons/{$old->id}")->assertSessionHas('error');
        $this->assertNotNull($old->fresh());
    }

    public function test_form_fields_reorder_and_delete_warning(): void
    {
        $this->application($this->student());
        $this->actingAs($this->staff('housing'));
        $ids = FormField::orderBy('sort_order')->pluck('id')->reverse()->values();
        $this->postJson('/admin/form-fields/reorder', ['order' => $ids->all()])->assertOk();
        $this->assertSame($ids->all(), FormField::orderBy('sort_order')->pluck('id')->all());

        $gpa = FormField::where('name', 'gpa')->first();
        $this->delete("/admin/form-fields/{$gpa->id}")->assertSessionHas('error');
        $this->delete("/admin/form-fields/{$gpa->id}", ['confirmed' => 1])->assertSessionHas('success');
        $national = FormField::where('name', 'national_id')->first();
        $this->delete("/admin/form-fields/{$national->id}", ['confirmed' => 1])->assertSessionHas('error');
    }

    public function test_criteria_applies_to_is_saved(): void
    {
        $this->actingAs($this->staff('housing'))->post('/admin/acceptance-criteria', ['name' => 'جدد', 'field_key' => 'gpa', 'operator' => 'gte', 'value' => '3', 'weight' => 5, 'applies_to' => 'new', 'is_active' => 1])
            ->assertSessionHasNoErrors();
        $this->assertSame('new', \App\Models\AcceptanceCriterion::where('name', 'جدد')->sole()->applies_to);
    }

    public function test_changes_are_audited_without_passwords(): void
    {
        config(['audit.console' => true]);
        \Illuminate\Database\Eloquent\Model::clearBootedModels();   // الحزمة تسجّل مراقبها عند إقلاع الموديل
        $app = $this->application($this->student());
        $admin = $this->staff('housing');
        $this->actingAs($admin)->patch("/admin/applications/{$app->id}/status", ['status' => 'waitlisted']);
        $audit = $app->audits()->where('event', 'updated')->first();
        $this->assertSame([$admin->id, 'waitlisted'], [$audit->user_id, $audit->new_values['status']]);

        $this->actingAs($this->staff('superadmin'))->put("/admin/users/{$admin->id}", ['name' => 'اسم جديد', 'email' => $admin->email, 'role' => 'housing_admin',
            'branch_id' => $admin->branch_id, 'is_active' => 1, 'password' => 'another123', 'password_confirmation' => 'another123'])->assertSessionHasNoErrors();
        $this->assertArrayNotHasKey('password', $admin->audits()->latest('id')->first()->new_values);
        $this->get('/admin/audits?model=Application')->assertOk()->assertSee('اسم جديد');
    }

    public function test_notification_center_marks_as_read(): void
    {
        $supervisor = $this->staff('supervisor');
        $id = \Illuminate\Support\Str::uuid()->toString();
        $supervisor->notifications()->create(['id' => $id, 'type' => 'x', 'data' => ['title' => 'عنوان الإشعار', 'body' => 'نص', 'url' => '/supervisor/complaints']]);
        $this->actingAs($supervisor)->get('/notifications')->assertOk()->assertSee('عنوان الإشعار');
        $this->get("/notifications/{$id}")->assertRedirect('/supervisor/complaints');
        $this->assertSame(0, $supervisor->unreadNotifications()->count());
        $this->actingAs($this->staff('finance'))->get("/notifications/{$id}")->assertNotFound();
    }
}
