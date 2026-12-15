<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PortalLoginController extends Controller
{
    public function show(Request $request, string $role)
    {
        if ($request->user()?->role === $role) {
            return redirect()->route($role.'.dashboard');
        }

        return view('auth.login', ['role' => $role]);
    }

    public function login(Request $request, string $role)
    {
        if ($request->user()?->role === $role) {
            return redirect()->route($role.'.dashboard');
        }

        $credentials = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ], [], ['identifier' => 'email or mobile number']);

        $identifier = $credentials['identifier'];
        $field = str_starts_with($identifier, '+') ? 'sign_in_phone' : 'email';
        if ($field === 'sign_in_phone') {
            $identifier = str_replace([' ', '-', '(', ')'], '', $identifier);
        }
        $key = 'portal-login:'.hash('sha256', Str::lower($identifier).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['identifier' => 'Too many sign-in attempts. Try again in a minute.']);
        }

        if (!Auth::attempt([$field => $identifier, 'password' => $credentials['password'], 'role' => $role])) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['identifier' => 'The sign-in details do not match an account for this portal.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $dashboard = route($role.'.dashboard');

        $intended = $request->session()->pull('url.intended');
        if ($role === 'student' && is_string($intended) && str_starts_with($intended, url('/student').'/')) {
            return redirect()->to($intended);
        }

        return redirect()->to($dashboard);
    }

    public function logout(Request $request, string $role)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($role.'.login')->with('success', 'You have signed out.');
    }
}
