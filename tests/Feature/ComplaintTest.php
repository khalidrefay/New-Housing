<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Notifications\SystemNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\HousingTestCase;

/** الشكاوى من جهة المشرف والإدارة. جهة الطالب في بوابة الطالب (student-portal) */
class ComplaintTest extends HousingTestCase
{
    public function test_supervisor_handles_a_student_complaint(): void
    {
        config(['housing.student_portal_url' => 'https://portal.test']);
        $student = $this->student();
        $building = $this->building();
        $this->house($student, $building);
        $c = Complaint::create(['user_id' => $student->id, 'building_id' => $building->id, 'type' => 'plumbing', 'title' => 'تسريب', 'body' => 'b', 'status' => 'open']);

        $supervisor = $this->staff('supervisor');
        $this->travel(3)->hours();
        $this->actingAs($supervisor)->get("/supervisor/complaints/{$c->id}")->assertOk();
        $this->patch("/supervisor/complaints/{$c->id}/status", ['status' => 'closed'])->assertSessionHasErrors('status');
        $this->patch("/supervisor/complaints/{$c->id}/status", ['status' => 'pending_feedback']);
        $this->assertSame(3.0, $c->fresh()->responseHours());
        Notification::assertSentTo($student, SystemNotification::class, fn ($n) => $n->url === "https://portal.test/complaints/{$c->id}");
    }

    public function test_supervisor_complaint_images_are_private(): void
    {
        $building = $this->building();
        $supervisor = $this->staff('supervisor');
        $this->actingAs($supervisor)->post('/supervisor/complaints', ['building_id' => $building->id, 'type' => 'electrical', 'priority' => 'high',
            'title' => 'عطل', 'body' => 'ب', 'images' => [UploadedFile::fake()->image('a.png')]])->assertSessionHasNoErrors();
        $c = Complaint::sole();
        Storage::disk('shared')->assertExists($c->images[0]);

        $this->get("/complaints/{$c->id}/images/0")->assertOk();
        $this->get("/complaints/{$c->id}/images/5")->assertNotFound();
        $this->get("/supervisor/complaints/{$c->id}")->assertOk()->assertSee("/complaints/{$c->id}/images/0");
        $this->actingAs($this->staff('housing'))->get("/admin/complaints/{$c->id}")->assertOk()->assertSee("/complaints/{$c->id}/images/0");
        $this->get("/complaints/{$c->id}/images/0")->assertOk();
        $this->actingAs($this->staff('finance'))->get("/complaints/{$c->id}/images/0")->assertForbidden();
        $this->actingAs($this->staff('housing', 'sedr'))->get("/complaints/{$c->id}/images/0")->assertNotFound();
    }

    public function test_privacy_and_comments(): void
    {
        $owner = $this->student();
        $building = $this->building();
        $this->house($owner, $building);
        $c = Complaint::create(['user_id' => $owner->id, 'building_id' => $building->id, 'type' => 'other', 'title' => 't', 'body' => 'b', 'status' => 'open']);

        $this->actingAs($this->staff('finance'))->post("/complaints/{$c->id}/comments", ['body' => 'x'])->assertForbidden();
        $this->actingAs($this->staff('housing', 'sedr'))->post("/complaints/{$c->id}/comments", ['body' => 'x'])->assertNotFound();

        $this->actingAs($this->staff('housing'))->post("/complaints/{$c->id}/comments", ['body' => 'سنرسل فنياً'])->assertSessionHas('success');
        $this->assertNotNull($c->fresh()->first_response_at);
        Notification::assertSentTo($owner, SystemNotification::class);
        $this->get("/admin/complaints/{$c->id}")->assertOk()->assertSee('سنرسل فنياً');
        $this->patch("/admin/complaints/{$c->id}/status", ['status' => 'rejected'])->assertSessionHasErrors('admin_note');
        $this->patch("/admin/complaints/{$c->id}/status", ['status' => 'rejected', 'admin_note' => 'مكررة'])->assertSessionHasNoErrors();
        $this->post("/complaints/{$c->id}/comments", ['body' => 'x'])->assertForbidden();   // مغلقة
        $this->get('/admin/complaints')->assertOk();
    }
}
