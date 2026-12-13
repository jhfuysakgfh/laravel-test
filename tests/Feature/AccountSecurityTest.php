<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_login_and_registration_are_throttled_independently(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/login', ['email' => 'student@example.com', 'password' => 'wrong'])->assertUnauthorized();
        }

        $this->postJson('/api/login', ['email' => 'Student@example.com', 'password' => 'wrong'])->assertTooManyRequests();
        $this->postJson('/api/login', ['email' => 'other@example.com', 'password' => 'wrong'])->assertUnauthorized();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/register', [])->assertUnprocessable();
        }

        $this->postJson('/api/register', [])->assertTooManyRequests();
    }

    public function test_admin_cannot_request_or_redeem_password_reset_links(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->get(route('admin.login'))->assertOk()->assertDontSee('Forgot your password?');
        $this->get(route('student.login'))->assertSee('Forgot your password?');
        $this->get(route('password.request', ['role' => 'admin']))->assertRedirectToRoute('admin.login');
        $this->post(route('password.email'), ['email' => $admin->email])->assertSessionHas('success');
        Notification::assertNothingSent();

        $this->post(route('password.update'), [
            'email' => $admin->email,
            'token' => Password::createToken($admin),
            'password' => 'NewPortal1!',
            'password_confirmation' => 'NewPortal1!',
        ])->assertSessionHasErrors('email');
        $this->assertSame($admin->password, $admin->fresh()->password);
    }

    public function test_password_reset_uses_the_configured_origin_and_the_token_can_only_be_used_once(): void
    {
        config(['app.url' => 'https://portal.example.test']);
        Notification::fake();
        $user = User::factory()->create(['role' => 'teacher']);
        $user->createToken('existing token');

        $this->get(route('teacher.login'))->assertSee('Forgot your password?');
        $this->from(route('password.request'))->withHeader('Host', 'alternate.example.test')
            ->post('/forgot-password', ['email' => $user->email])->assertRedirect();
        $notification = Notification::sent($user, ResetPassword::class)->sole();
        $url = $notification->toMail($user)->actionUrl;
        $this->assertSame('portal.example.test', parse_url($url, PHP_URL_HOST));
        $this->get($url)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')->assertSee($user->email);

        $credentials = [
            'email' => $user->email,
            'token' => $notification->token,
            'password' => 'NewPortal1!',
            'password_confirmation' => 'NewPortal1!',
        ];

        $this->post(route('password.update'), $credentials)->assertRedirectToRoute('teacher.login');
        $this->assertTrue(Hash::check($credentials['password'], $user->fresh()->password));
        $this->assertFalse($user->tokens()->exists());
        $this->post(route('password.update'), $credentials)->assertSessionHasErrors('email');
    }

    public function test_expired_tokens_are_rejected_and_reset_requests_do_not_reveal_account_existence(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $token = Password::createToken($user);
        $this->travel(61)->minutes();

        $this->post(route('password.update'), [
            'email' => $user->email,
            'token' => $token,
            'password' => 'NewPortal1!',
            'password_confirmation' => 'NewPortal1!',
        ])->assertSessionHasErrors('email');

        $message = 'If an account matches that email, you will receive a password reset link.';
        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('success', $message);
        $this->post(route('password.email'), ['email' => 'missing@example.com'])->assertSessionHas('success', $message);
        Notification::assertSentTimes(ResetPassword::class, 1);
    }
}
