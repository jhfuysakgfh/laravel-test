@extends('layouts.auth')

@section('title', 'Reset password')
@section('auth-class', 'admin-login recovery')

@section('panel')
    <h2>Account recovery</h2>
    <p>Keep your reset link private. It expires after {{ config('auth.passwords.users.expire') }} minutes.</p>
@endsection

@section('heading')
    <h1 id="auth-title">{{ $token === null ? 'Forgot your password?' : 'Choose a new password' }}</h1>
    <p class="auth-intro">{{ $token === null
        ? 'Enter your account email to request a reset link.'
        : 'Confirm your email and choose a password you haven?t used before.' }}</p>
@endsection

@section('form')
    <form method="POST" action="{{ route($token === null ? 'password.email' : 'password.update', absolute: false) }}">
        @csrf
        @if ($token !== null)
            <input type="hidden" name="token" value="{{ $token }}">
        @endif
        <div class="auth-field">
            <label for="recovery-email">Account email</label>
            <input id="recovery-email" type="email" name="email" autocomplete="email" required
                   placeholder="you@example.com" maxlength="255" value="{{ old('email', $email ?? '') }}">
        </div>
        @if ($token !== null)
            <div class="auth-field">
                <label for="new-password">New password</label>
                <div class="auth-password">
                    <input id="new-password" type="password" name="password" autocomplete="new-password"
                       required aria-describedby="password-hint">
                    <button type="button" data-password-toggle aria-controls="new-password" aria-pressed="false" hidden>Show</button>
                </div>
                <small id="password-hint">Use at least 8 characters with an uppercase letter, a lowercase letter, a number, and a symbol.</small>
            </div>
            <div class="auth-field">
                <label for="confirm-password">Confirm new password</label>
                <div class="auth-password">
                    <input id="confirm-password" type="password" name="password_confirmation" autocomplete="new-password" required>
                    <button type="button" data-password-toggle aria-controls="confirm-password" aria-pressed="false" hidden>Show</button>
                </div>
            </div>
        @endif
        <button type="submit" class="desk-button auth-submit">{{ $token === null ? 'Send reset link' : 'Reset password' }}</button>
    </form>
    @if ($token === null)
        <p class="auth-footer"><a href="{{ route($loginRoute) }}">Back to sign-in</a></p>
    @else
        <p class="auth-footer"><a href="{{ route('password.request') }}">Request a new reset link</a></p>
    @endif
@endsection
