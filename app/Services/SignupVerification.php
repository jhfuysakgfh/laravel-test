<?php

namespace App\Services;

use App\Notifications\SignupCode;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class SignupVerification
{
    private function key(string $email): string
    {
        return 'signup:'.hash('sha256', strtolower($email));
    }

    public function send(string $email): void
    {
        if (! app()->runningUnitTests() && in_array(config('mail.default'), ['log', 'array'], true)) {
            throw ValidationException::withMessages([
                'email' => 'Email delivery is not configured. Please contact the site administrator.',
            ]);
        }

        $key = $this->key($email);
        if (! Cache::add($key.':cooldown', true, 60)) {
            throw ValidationException::withMessages(['email' => 'Wait one minute before requesting another code.']);
        }

        $code = (string) random_int(100000, 999999);
        try {
            Notification::route('mail', $email)->notify(new SignupCode($code));
        } catch (\Throwable $error) {
            report($error);
            Cache::forget($key.':cooldown');
            throw ValidationException::withMessages(['email' => 'Could not send the code. Please try again later.']);
        }

        Cache::lock($key.':lock', 5)->block(3, function () use ($key, $code) {
            Cache::put($key, [
                'digest' => hash_hmac('sha256', $key.$code, config('app.key')),
                'remaining' => 5,
                'expires' => now()->addMinutes(10)->timestamp,
            ], 600);
        });
    }

    public function consume(string $email, string $code): void
    {
        $key = $this->key($email);
        $valid = Cache::lock($key.':lock', 5)->block(3, function () use ($key, $code) {
            $entry = Cache::get($key);
            if (! $entry || $entry['expires'] <= now()->timestamp) {
                return false;
            }

            $matches = hash_equals($entry['digest'], hash_hmac('sha256', $key.$code, config('app.key')));
            if ($matches || --$entry['remaining'] === 0) {
                Cache::forget($key);
            } else {
                Cache::put($key, $entry, $entry['expires'] - now()->timestamp);
            }

            return $matches;
        });

        if (! $valid) {
            throw ValidationException::withMessages(['email_code' => 'Invalid or expired email code. Check your inbox or request a new code.']);
        }
    }
}
