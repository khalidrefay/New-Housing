<?php

namespace Tests\Feature;

use App\Models\FormField;
use App\Notifications\SystemNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\HousingTestCase;

/** حدود تطبيق الإدارة مع الطلاب: الطلاب يستخدمون بوابة الطالب، والإدارة تراجع طلباتهم */
class StudentAccessTest extends HousingTestCase
{
    public function test_students_cannot_log_in_here(): void
    {
        $student = $this->student(['email' => 's@housing.edu']);
        $this->post('/login', ['email' => 's@housing.edu', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => 'housing.tur@housing.edu', 'password' => 'Housing@123'])->assertRedirect(route('admin.dashboard'));
        $this->get('/register')->assertNotFound();
    }

    public function test_students_cannot_enter_staff_areas(): void
    {
        $this->actingAs($this->student());
        foreach (['/admin/dashboard', '/admin/payments', '/admin/users', '/admin/audits', '/supervisor/dashboard'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_admin_does_not_see_or_decide_drafts(): void
    {
        $app = $this->application($this->student(['name' => 'طالب المسودة']), 'draft');
        $this->actingAs($this->staff('housing'))->get('/admin/applications')->assertOk()->assertDontSee('طالب المسودة');
        $this->patch("/admin/applications/{$app->id}/status", ['status' => 'pending_payment'])->assertSessionHas('error');
        $this->assertSame('draft', $app->fresh()->status);
    }

    public function test_reopening_an_application_notifies_the_student_with_a_portal_link(): void
    {
        config(['housing.student_portal_url' => 'https://portal.test']);
        $student = $this->student();
        $app = $this->application($student);
        $this->actingAs($this->staff('housing'))->patch("/admin/applications/{$app->id}/status", ['status' => 'draft', 'rejection_reason' => 'صحّح المعدل'])->assertSessionHas('success');
        $this->assertSame('draft', $app->fresh()->status);
        Notification::assertSentTo($student, SystemNotification::class, fn ($n) => $n->url === 'https://portal.test/dashboard' && str_contains($n->body, 'صحّح المعدل'));
    }

    public function test_uploaded_form_files_open_from_the_shared_folder(): void
    {
        FormField::create(['label' => 'شهادة طبية', 'name' => 'medical', 'type' => 'file', 'is_required' => false, 'is_active' => true, 'sort_order' => 99]);
        $app = $this->application($this->student());
        Storage::disk('shared')->put($path = "applications/{$app->id}/m.pdf", '%PDF');
        $app->update(['form_data' => $app->form_data + ['medical' => $path]]);

        $this->actingAs($this->staff('housing'))->get("/admin/applications/{$app->id}")->assertOk()->assertSee('شهادة طبية');
        $this->get("/admin/applications/{$app->id}/files/medical")->assertOk();
        $this->get("/admin/applications/{$app->id}/files/college")->assertNotFound();   // حقل نصي لا يقرأ ملفات
        $this->actingAs($this->staff('housing', 'sedr'))->get("/admin/applications/{$app->id}/files/medical")->assertNotFound();
    }
}
