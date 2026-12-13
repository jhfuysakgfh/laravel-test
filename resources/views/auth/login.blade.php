@extends('layouts.auth')

@section('title', ucfirst($role).' sign-in')

@section('auth-class', $role === 'admin' ? 'admin-login' : 'admin-login role-auth '.$role.'-login')

@section('panel')
    <h2>{{ match ($role) {
        'admin' => 'Administration',
        'teacher' => 'Your teaching workspace',
        default => 'Your online classroom',
    } }}</h2>
    <p>{{ match ($role) {
        'admin' => 'Review content, monitor accounts, and oversee live classes.',
        'teacher' => 'Share resources and schedule live classes.',
        default => 'Open your lessons, notes, and upcoming live classes.',
    } }}</p>
@endsection

@section('heading')
    <h1 id="auth-title">{{ ucfirst($role) }} sign-in</h1>
    <p class="auth-intro">Use your account email or linked mobile number and password.</p>
@endsection

@section('form')
    <form method="POST" action="{{ route($role.'.login.submit') }}" novalidate>
        @csrf
        <div class="auth-field">
            <label for="login-identifier">Email or mobile number</label>
            <input id="login-identifier" name="identifier" type="text" autocomplete="username"
                   autocapitalize="none" spellcheck="false" value="{{ old('identifier') }}"
                   @error('identifier') aria-invalid="true" @enderror>
        </div>
        <div class="auth-field">
            <label for="login-password">Password</label>
            <div class="auth-password">
                <input id="login-password" type="password" name="password" autocomplete="current-password"
                       @error('password') aria-invalid="true" @enderror>
                <button type="button" data-password-toggle aria-controls="login-password" aria-pressed="false" hidden>Show</button>
            </div>
        </div>
        <button type="submit" class="desk-button auth-submit">Sign in</button>
    </form>

    @if ($role !== 'admin')
        <p class="auth-footer"><a href="{{ route('password.request', ['role' => $role]) }}">Forgot your password?</a></p>
        <p class="auth-footer">New to {{ config('app.name') }}? <a href="{{ route('register', ['role' => $role]) }}">Create a {{ $role }} account</a></p>
    @endif
@endsection
