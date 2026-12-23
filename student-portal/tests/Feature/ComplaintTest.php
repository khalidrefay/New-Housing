<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Notifications\SystemNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\PortalTestCase;

class ComplaintTest extends PortalTestCase
{
    private array $payload = ['type' => 'plumbing', 'priority' => 'high', 'title' => 'تسريب', 'body' => 'تسريب مياه'];

    /** صورة PNG حقيقية (1×1) لا تحتاج إضافة gd */
    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('a.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
    }

    public function test_full_lifecycle_from_the_student_side(): void
    {
        $student = $this->student();
        $this->actingAs($student)->get('/complaints/create')->assertRedirect(route('student.complaints.index'));
        $this->post('/complaints', $this->payload)->assertForbidden();   // غير مُسكَّن

        $building = $this->building();
        $bed = $this->house($student, $building);
        $this->get('/complaints/create')->assertOk();
        $this->post('/complaints', $this->payload + ['images' => array_fill(0, 6, $this->png())])->assertSessionHasErrors('images');
        $this->post('/complaints', $this->payload + ['images' => [$this->png()]])->assertSessionHasNoErrors();
        $c = Complaint::latest('id')->first();
        $this->assertSame([$building->id, $bed->room_id, 'open'], [$c->building_id, $c->room_id, $c->status]);
        Storage::disk('shared')->assertExists($c->images[0]);
        Notification::assertSentTo($this->staff('supervisor'), SystemNotification::class, fn ($n) => $n->url === "https://admin.test/supervisor/complaints/{$c->id}");
        Notification::assertSentTo($this->staff('housing_admin'), SystemNotification::class, fn ($n) => $n->url === "https://admin.test/admin/complaints/{$c->id}");

        $this->get("/complaints/{$c->id}")->assertOk()->assertSee(route('student.complaints.image', [$c, 0]));
        $this->get("/complaints/{$c->id}/images/0")->assertOk();
        $this->get("/complaints/{$c->id}/images/3")->assertNotFound();

        // المشرف أنهى العمل (من تطبيق الإدارة)
        $c->update(['status' => 'pending_feedback']);
        $this->get("/complaints/{$c->id}")->assertSee('هل تم حل المشكلة');
        $this->post("/complaints/{$c->id}/feedback", ['resolved' => 0])->assertSessionHasErrors('comment');
        $this->post("/complaints/{$c->id}/feedback", ['resolved' => 0, 'comment' => 'ما زال يسرّب']);
        $this->assertSame('in_progress', $c->fresh()->status);
        $this->assertSame('ما زال يسرّب', $c->comments()->sole()->body);
        $this->post("/complaints/{$c->id}/feedback", ['resolved' => 1])->assertForbidden();   // ليست بانتظار التأكيد

        $c->refresh()->update(['status' => 'pending_feedback']);
        $this->post("/complaints/{$c->id}/feedback", ['resolved' => 1]);
        $this->assertSame('closed', $c->fresh()->status);
        $this->assertNotNull($c->fresh()->closed_at);
        $this->post("/complaints/{$c->id}/comments", ['body' => 'x'])->assertForbidden();   // مغلقة
    }

    public function test_students_only_see_their_own_complaints(): void
    {
        $owner = $this->student();
        $building = $this->building();
        $this->house($owner, $building);
        $c = Complaint::create(['user_id' => $owner->id, 'building_id' => $building->id, 'type' => 'other', 'title' => 't', 'body' => 'b',
            'status' => 'open', 'images' => ['complaints/x.png']]);
        Storage::disk('shared')->put('complaints/x.png', 'x');

        $this->actingAs($this->student())->get("/complaints/{$c->id}")->assertForbidden();
        $this->get("/complaints/{$c->id}/images/0")->assertForbidden();
        $this->post("/complaints/{$c->id}/comments", ['body' => 'x'])->assertForbidden();

        $this->actingAs($owner)->post("/complaints/{$c->id}/comments", ['body' => 'متى يأتي الفني؟'])->assertSessionHas('success');
        Notification::assertSentTo($this->staff('supervisor'), SystemNotification::class);
        $this->get('/complaints')->assertOk()->assertSee('t');
    }
}
