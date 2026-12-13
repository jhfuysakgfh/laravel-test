<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function signupCode(string $email, string $url = '/register/code'): string
    {
        \Illuminate\Support\Facades\Notification::fake();
        $this->postJson($url, ['email' => $email])->assertOk();
        $code = null;
        \Illuminate\Support\Facades\Notification::assertSentOnDemand(
            \App\Notifications\SignupCode::class,
            function ($notification, $channels, $recipient) use ($email, &$code) {
                $code = $notification->code;

                return $recipient->routes['mail'] === $email && $channels === ['mail'];
            }
        );

        return $code;
    }
}
