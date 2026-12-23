<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerificationCodeNotification;
use App\Services\EmailVerificationService;
use Illuminate\Support\Facades\Notification;
use Tests\PortalTestCase;

class AccountTest extends PortalTestCase
{
    private function registration(array $o = []): array
    {
        return $o + ['name' => 'أحمد محمد علي حسن', 'email' => 'ahmed@uni.edu', 'phone' => '01012345678', 'gender' => 'male',
            'branch_id' => $this->tur->id, 'password' => 'secret123', 'password_confirmation' => 'secret123'];
    }

    public function test_student_registers_and_activates_with_emailed_code(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/register')->assertOk()->assertSee('@uni.edu');
        $this->post('/register', $this->registration())->assertRedirect(route('verification.show'));

        $user = User::where('email', 'ahmed@uni.edu')->first();
        $this->assertTrue($user->isStudent());
        $this->get('/dashboard')->assertRedirect(route('verification.show'));

        $code = null;
        Notification::assertSentTo($user, VerificationCodeNotification::class, function ($n) use (&$code) { $code = $n->code; return true; });
        $this->post('/verify-email', ['code' => $code === '000000' ? '111111' : '000000'])->assertSessionHasErrors('code');
        $this->post('/verify-email', ['code' => $code])->assertRedirect(route('student.dashboard'));
        $this->get('/dashboard')->assertOk();
    }

    public function test_code_is_locked_after_too_many_wrong_attempts(): void
    {
        $user = $this->student(['email_verified_at' => null]);
        $service = app(EmailVerificationService::class);
        $service->send($user);
        $code = null;
        Notification::assertSentTo($user, VerificationCodeNotification::class, function ($n) use (&$code) { $code = $n->code; return true; });
        foreach (range(1, 5) as $i) {
            $this->assertFalse($service->verify($user, 'wrong!'));
        }
        $this->assertFalse($service->verify($user, $code));
    }

    public function test_registration_rejects_other_domains_short_names_and_taken_emails(): void
    {
        $this->post('/register', $this->registration(['email' => 'a@gmail.com']))->assertSessionHasErrors('email');
        $this->post('/register', $this->registration(['email' => 'a@evil-uni.edu']))->assertSessionHasErrors('email');
        $this->post('/register', $this->registration(['name' => 'أحمد محمد']))->assertSessionHasErrors('name');
        $this->student(['email' => 'ahmed@uni.edu']);
        $this->post('/register', $this->registration())->assertSessionHasErrors('email');
    }

    public function test_unverified_account_does_not_block_the_real_owner(): void
    {
        $squatter = $this->student(['email' => 'ahmed@uni.edu', 'email_verified_at' => null]);
        $this->post('/register', $this->registration())->assertRedirect(route('verification.show'));
        $this->assertNull(User::find($squatter->id));
        $this->assertSame(1, User::where('email', 'ahmed@uni.edu')->count());
    }

    public function test_only_active_students_can_log_in(): void
    {
        $this->student(['email' => 's@uni.edu']);
        $this->post('/login', ['email' => 's@uni.edu', 'password' => 'password'])->assertRedirect(route('student.dashboard'));
        $this->post('/logout')->assertRedirect(route('login'));

        $this->post('/login', ['email' => 'housing_admin.tur@housing.edu', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->student(['email' => 'off@uni.edu', 'is_active' => false]);
        $this->post('/login', ['email' => 'off@uni.edu', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_staff_session_cannot_use_the_portal(): void
    {
        $this->actingAs($this->staff('housing_admin'))->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_notification_center_opens_and_marks_as_read(): void
    {
        $student = $this->student();
        $id = \Illuminate\Support\Str::uuid()->toString();
        $student->notifications()->create(['id' => $id, 'type' => 'x', 'data' => ['title' => 'عنوان الإشعار', 'body' => 'نص', 'url' => '/payment']]);
        $this->actingAs($student)->get('/notifications')->assertOk()->assertSee('عنوان الإشعار');
        $this->get("/notifications/{$id}")->assertRedirect('/payment');
        $this->assertSame(0, $student->unreadNotifications()->count());
        $this->actingAs($this->student())->get("/notifications/{$id}")->assertNotFound();
    }
}
