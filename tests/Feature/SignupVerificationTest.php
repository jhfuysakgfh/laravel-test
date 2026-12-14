<?php

namespace Tests\Feature;

use App\Services\SignupVerification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SignupVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_signup_email_contains_the_code_without_local_links(): void
    {
        config(['mail.default' => 'array', 'app.url' => 'http://localhost']);
        \Illuminate\Support\Facades\Notification::route('mail', 'student@example.test')
            ->notify(new \App\Notifications\SignupCode('123456'));

        $message = \Illuminate\Support\Facades\Mail::mailer()->getSymfonyTransport()
            ->messages()->sole()->getOriginalMessage();
        $this->assertStringContainsString('123456', $message->getTextBody());
        $this->assertStringContainsString('10 minutes', $message->getTextBody());
        $this->assertStringNotContainsString('http', $message->getTextBody());
        $html = $message->getHtmlBody();
        $this->assertStringContainsString('123456', $html);
        $this->assertStringContainsString('10 minutes', $html);
        $this->assertStringNotContainsString('localhost', $html);
    }

    public function test_both_registration_paths_require_a_matching_unexpired_code(): void
    {
        $email = 'teacher@example.test';
        $data = ['email' => $email, 'name' => 'Test', 'role' => 'teacher',
            'board' => 'CBSE', 'teacher_terms' => '1',
            'class_start_date' => today('Asia/Kolkata')->addDay()->toDateString(),
            'password' => 'Test@123', 'password_confirmation' => 'Test@123'];
        $this->postJson('/register', $data)->assertJsonValidationErrors('email_code');
        $this->postJson('/api/register', $data)->assertJsonValidationErrors('email_code');
        $code = $this->signupCode($email);
        $this->postJson('/register/code', ['email' => $email])->assertJsonValidationErrors('email');
        $this->postJson('/api/register', ['email_code' => $code, 'email' => 'other@example.test'] + $data)
            ->assertJsonValidationErrors('email_code');
        $this->postJson('/teacher/register', ['email_code' => '000000'] + $data)->assertJsonValidationErrors('email_code');
        $this->travel(11)->minutes();
        $this->postJson('/register', ['email_code' => $code] + $data)->assertJsonValidationErrors('email_code');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_a_code_can_only_be_used_once(): void
    {
        $email = 'test@example.test';
        $code = $this->signupCode($email);
        $verification = app(SignupVerification::class);
        $verification->consume($email, $code);
        $this->expectException(ValidationException::class);
        $verification->consume($email, $code);
    }

    public function test_five_wrong_guesses_invalidate_the_code(): void
    {
        $email = 'test@example.test';
        $code = $this->signupCode($email);
        $verification = app(SignupVerification::class);
        for ($i = 0; $i < 5; $i++) {
            try {
                $verification->consume($email, '000000');
                $this->fail('Wrong code accepted');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('email_code', $e->errors());
            }
        }
        $this->expectException(ValidationException::class);
        $verification->consume($email, $code);
    }
}
