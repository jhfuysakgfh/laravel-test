<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app['mail.manager']->extend('brevo', fn (array $config) => new \App\Mail\BrevoTransport((string) $config['key']));

        Gate::define('manage-curriculum', fn (User $user): bool => $user->isAdmin());

        RateLimiter::for('api-login', function (Request $request): array {
            $email = $request->input('email');
            $identifier = is_string($email) ? Str::lower(trim($email)) : '';

            return [
                Limit::perMinute(30)->by('ip:'.$request->ip()),
                Limit::perMinute(5)->by('account-ip:'.hash('sha256', $identifier.'|'.$request->ip())),
            ];
        });

        RateLimiter::for('api-register', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        ResetPassword::createUrlUsing(fn (User $user, string $token): string =>
            rtrim(config('app.url'), '/').route('password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ], absolute: false));
    }
}
