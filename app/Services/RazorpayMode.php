<?php

namespace App\Services;

class RazorpayMode
{
    public static function live(): bool
    {
        return config('services.razorpay.live') === true;
    }

    public static function key(bool $demo = false): string
    {
        return (string) config('services.razorpay.'.($demo && !self::live() ? 'demo_test_key' : 'key'));
    }

    public static function secret(bool $demo = false): string
    {
        return (string) config('services.razorpay.'.($demo && !self::live() ? 'demo_test_secret' : 'secret'));
    }

    public static function ready(bool $demo = false): bool
    {
        if (!$demo || self::live()) {
            if (!config('services.razorpay.enabled') || !filled(config('services.razorpay.webhook_secret'))) {
                return false;
            }
        }

        return str_starts_with(self::key($demo), self::live() ? 'rzp_live_' : 'rzp_test_')
            && filled(self::secret($demo));
    }
}
