@extends('layouts.auth')

@section('title', 'Create an account')

@section('auth-class', 'admin-login role-auth campus-signup')

@section('panel')
    <div class="student-intro">
        <h2>Your online classroom</h2>
        <p>Find lessons, download notes and join live classes with your teachers.</p>
    </div>
    <div class="teacher-intro">
        <h2>Your teaching workspace</h2>
        <p>Share lessons, publish study materials and schedule live classes for your students.</p>
    </div>
@endsection

@section('heading')
    <h1 id="auth-title">Create an account</h1>
@endsection

@section('form')
    <form id="signup-form" method="POST" action="{{ route('register.submit') }}" novalidate>
        @csrf
        <fieldset class="signup-roles" @error('role') aria-invalid="true" @enderror>
            <legend>I am a</legend>
            <div class="signup-role-options">
                @foreach (['student' => 'Student', 'teacher' => 'Teacher'] as $value => $label)
                    <label>
                        <input type="radio" name="role" value="{{ $value }}" @checked($role === $value)
                               data-login="{{ route($value.'.login') }}">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="auth-field">
            <label for="signup-name">Full name</label>
            <input id="signup-name" name="name" value="{{ old('name') }}" autocomplete="name"
                   @error('name') aria-invalid="true" @enderror>
        </div>
        <div class="auth-field">
            <label for="signup-board">Board</label>
            <select id="signup-board" name="board" required @error('board') aria-invalid="true" @enderror>
                <option value="">Select your board</option>
                @foreach ($boards as $board)
                    <option value="{{ $board }}" @selected(old('board') === $board)>{{ $board }}</option>
                @endforeach
            </select>
        </div>
        <div class="auth-field" data-signup-role="teacher">
            <label for="signup-start">Class start date</label>
            <input type="date" id="signup-start" name="class_start_date" value="{{ old('class_start_date') }}"
                   min="{{ $startDates[0] }}" max="{{ $startDates[1] }}" aria-describedby="start-hint"
                   @error('class_start_date') aria-invalid="true" @enderror>
            <small id="start-hint">Choose today or a date within one month. Students will see this date.</small>
        </div>
        <div class="auth-field" data-signup-role="student">
            <label for="signup-class">Class</label>
            <select id="signup-class" name="preferred_class_id" @disabled($classes->isEmpty()) @error('preferred_class_id') aria-invalid="true" @enderror>
                <option value="">{{ $classes->isEmpty() ? 'No classes available' : 'Select your class' }}</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected((string) old('preferred_class_id', request()->integer('class')) === (string) $class->id)>
                        {{ $class->name }}@if ($class->board) &middot; {{ $class->board->name }}@endif
                    </option>
                @endforeach
            </select>
        </div>
        <div class="auth-field">
            <label for="signup-email">Email address</label>
            <input id="signup-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email"
                   @error('email') aria-invalid="true" @enderror>
        </div>
        <div class="auth-field">
            <label for="signup-code">Email verification code</label>
            <div class="signup-verification">
                <input id="signup-code" name="email_code" inputmode="numeric" maxlength="6"
                       autocomplete="one-time-code" placeholder="6-digit code" aria-describedby="code-status"
                       @error('email_code') aria-invalid="true" @enderror>
                <noscript><button type="submit" formaction="{{ route('register.code') }}">Send code</button></noscript>
                <button hidden type="button" id="send-code" data-url="{{ route('register.code') }}">Send code</button>
            </div>
            <small id="code-status" role="status">Send a code to your email before creating your account.</small>
        </div>
        <div class="auth-field">
            <label for="signup-password">Password</label>
            <div class="auth-password">
                <input id="signup-password" type="password" name="password" autocomplete="new-password"
                       aria-describedby="signup-password-hint" @error('password') aria-invalid="true" @enderror>
                <button type="button" data-password-toggle aria-controls="signup-password" aria-pressed="false" hidden>Show</button>
            </div>
        </div>
        <div class="auth-field">
            <label for="signup-confirmation">Confirm password</label>
            <div class="auth-password">
                <input id="signup-confirmation" type="password" name="password_confirmation" autocomplete="new-password">
                <button type="button" data-password-toggle aria-controls="signup-confirmation" aria-pressed="false" hidden>Show</button>
            </div>
        </div>
        <small id="signup-password-hint">Use 8 or more characters with uppercase and lowercase letters, a number and a symbol.</small>
        <label data-signup-role="teacher" class="teacher-terms">
            <input type="checkbox" name="teacher_terms" value="1" @checked(old('teacher_terms') === '1')
                   @error('teacher_terms') aria-invalid="true" @enderror>
            <span>I agree to teach each student who subscribes to my classes for at least one month from the start of their subscription.</span>
        </label>
        <button type="submit" class="desk-button auth-submit">Create account</button>
    </form>
    <p class="auth-footer">Already have an account? <a id="signup-signin" href="{{ route($role.'.login') }}">Sign in</a></p>
@endsection
