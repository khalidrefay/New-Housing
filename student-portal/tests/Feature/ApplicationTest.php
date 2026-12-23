<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\FormField;
use App\Notifications\SystemNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\PortalTestCase;

class ApplicationTest extends PortalTestCase
{
    public function test_draft_then_submit_then_locked(): void
    {
        $student = $this->student();
        $this->actingAs($student)->get('/application')->assertOk()->assertSee('الرقم القومي');
        $this->post('/application', ['action' => 'draft', 'form' => ['college' => 'الطب']])->assertSessionHasNoErrors();
        $app = Application::where('user_id', $student->id)->sole();
        $this->assertSame(['draft', $this->tur->id], [$app->status, $app->branch_id]);

        $this->post('/application', ['action' => 'submit', 'applicant_type' => 'new', 'form' => ['college' => 'الطب']])
            ->assertSessionHasErrors(['form.national_id', 'form.level']);
        $this->assertSame('draft', $app->fresh()->status);

        $this->post('/application', ['action' => 'submit', 'applicant_type' => 'new', 'form' => $this->validForm()])->assertSessionHasNoErrors();
        $this->assertSame('submitted', $app->fresh()->status);
        $this->assertNotNull($app->fresh()->submitted_at);
        Notification::assertSentTo($student, SystemNotification::class, fn ($n) => $n->title === 'تم استلام طلبك');

        $this->post('/application', ['action' => 'submit', 'applicant_type' => 'new', 'form' => $this->validForm(['gpa' => '4'])])->assertSessionHas('error');
        $this->assertSame('3.2', $app->fresh()->form_data['gpa']);
    }

    public function test_field_format_rules(): void
    {
        $this->actingAs($this->student());
        $bad = ['national_id' => '123', 'phone' => '0201', 'gpa' => '101', 'college' => 'غير موجودة'];
        $this->post('/application', ['action' => 'submit', 'applicant_type' => 'new', 'form' => $this->validForm($bad)])
            ->assertSessionHasErrors(array_map(fn ($k) => "form.$k", array_keys($bad)));
    }

    public function test_admin_defined_file_field_goes_to_the_shared_folder(): void
    {
        FormField::create(['label' => 'شهادة طبية', 'name' => 'medical', 'type' => 'file', 'is_required' => true, 'is_active' => true, 'sort_order' => 99]);
        $student = $this->student();
        $this->actingAs($student);
        $this->post('/application', ['action' => 'submit', 'applicant_type' => 'new', 'form' => $this->validForm()])->assertSessionHasErrors('form.medical');
        $this->post('/application', ['action' => 'submit', 'applicant_type' => 'new',
            'form' => $this->validForm(['medical' => UploadedFile::fake()->create('m.pdf', 50, 'application/pdf')])])->assertSessionHasNoErrors();

        $path = Application::where('user_id', $student->id)->sole()->form_data['medical'];
        Storage::disk('shared')->assertExists($path);
        $this->assertStringStartsWith('applications/', $path);
    }

    public function test_closed_season_blocks_new_but_not_reopened_applications(): void
    {
        $this->season->update(['apply_end' => now()->subDay()]);
        $student = $this->student();
        $this->actingAs($student)->post('/application', ['action' => 'draft', 'form' => []])->assertSessionHas('error');
        $this->assertSame(0, Application::count());

        // الإدارة أعادت الطلب للتعديل (من تطبيق الإدارة)
        $app = $this->application($student, 'draft', ['reviewed_at' => now(), 'rejection_reason' => 'صحّح المعدل']);
        $submitted = $app->submitted_at->toDateTimeString();
        $this->travel(2)->hours();
        $this->get('/application')->assertSee('صحّح المعدل');
        $this->post('/application', ['action' => 'submit', 'applicant_type' => 'new', 'form' => $this->validForm()])->assertSessionHasNoErrors()->assertSessionMissing('error');
        $app->refresh();
        $this->assertSame('submitted', $app->status);
        $this->assertSame($submitted, $app->submitted_at->toDateTimeString());   // لا يفقد أسبقيته
    }

    public function test_previously_housed_student_is_always_old(): void
    {
        $student = $this->student();
        $this->house($student, $this->building());
        $this->actingAs($student)->post('/application', ['action' => 'draft', 'applicant_type' => 'new', 'form' => []]);
        $this->assertSame('old', Application::where('user_id', $student->id)->sole()->applicant_type);
    }

    public function test_dashboard_renders_for_every_status(): void
    {
        $student = $this->student();
        $app = $this->application($student);
        $this->actingAs($student);
        foreach (['draft', 'submitted', 'pending_payment', 'payment_confirmed', 'accepted', 'rejected', 'waitlisted'] as $status) {
            $app->update(['status' => $status, 'payment_due_at' => now()->addDay()]);
            $this->get('/dashboard')->assertOk()->assertSee($app->status_arabic);
            $this->get('/payment')->assertOk();
            $this->get('/application')->assertOk();
        }
        $this->house($student, $this->building());
        $this->get('/dashboard')->assertOk()->assertSee('غرفتي')->assertSee('101');
    }
}
