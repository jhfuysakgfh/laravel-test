<?php

namespace Tests\Feature;

use App\Services\SignupVerification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BrevoMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_an_accepted_signup_code_can_be_used(): void
    {
        config(['mail.default' => 'brevo', 'mail.mailers.brevo.key' => 'fixture-key']);
        Http::preventStrayRequests();
        Http::fake(['api.brevo.com/v3/smtp/email' => Http::sequence()
            ->push(['message' => 'unauthorized'], 401)
            ->push(['messageId' => 'fixture-id'], 201)]);
        $email = 'teacher@example.test';
        $this->postJson('/register/code', compact('email'))->assertJsonValidationErrors('email');
        $this->postJson('/register/code', compact('email'))->assertSuccessful();
        $request = Http::recorded()->last()[0];
        $this->assertTrue($request->hasHeader('api-key', 'fixture-key'));
        $this->assertSame($email, $request['to'][0]['email']);
        $this->assertSame(1, preg_match('/\b\d{6}\b/', $request['textContent'], $match));
        $this->assertStringContainsString($match[0], $request['htmlContent']);
        app(SignupVerification::class)->consume($email, $match[0]);
    }
}
