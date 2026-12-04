@extends('layouts.auth')

@section('title', 'Create an account')

@section('panel')
    <h2>Your online classroom</h2>
    <p>Students can access lessons and live classes. Teachers can publish resources and schedule sessions.</p>
    <img src="{{ asset('signup-classroom.png') }}" width="1254" height="1254" alt="" class="auth-panel-image">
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
            <label for="signup-email">Email address</label>
            <input id="signup-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email"
                   @error('email') aria-invalid="true" @enderror>
        </div>
        <div class="auth-field" data-signup-role="student">
            <label for="signup-class">Class</label>
            <select id="signup-class" name="preferred_class_id" @error('preferred_class_id') aria-invalid="true" @enderror>
                <option value="">Select your class</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected((string) old('preferred_class_id') === (string) $class->id)>
                        {{ $class->name }}@if ($class->board) &middot; {{ $class->board->name }}@endif
                    </option>
                @endforeach
            </select>
        </div>
        <div class="auth-field" data-signup-role="student">
            <label for="signup-class-subject">Subject (optional)</label>
            <select id="signup-class-subject" name="preferred_class_subject_id" @error('preferred_class_subject_id') aria-invalid="true" @enderror>
                <option value="">Select a subject</option>
                @foreach ($classSubjects as $classId => $options)
                    @foreach ($options->sortBy('subject.name') as $option)
                        <option value="{{ $option->id }}" data-class-id="{{ $classId }}" data-subject="{{ $option->subject->name }}"
                                @selected((string) old('preferred_class_subject_id') === (string) $option->id)>
                            {{ $option->academicClass->name }} &middot; {{ $option->subject->name }}
                        </option>
                    @endforeach
                @endforeach
            </select>
        </div>
        <div class="auth-field" data-signup-role="teacher">
            <label for="signup-subject">Teaching subject (optional)</label>
            <select id="signup-subject" name="teaching_subject_id" @error('teaching_subject_id') aria-invalid="true" @enderror>
                <option value="">Select your teaching subject</option>
                @foreach ($subjects as $subject)
                    <option value="{{ $subject->id }}" @selected((string) old('teaching_subject_id') === (string) $subject->id)>
                        {{ $subject->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="auth-field">
            <label for="signup-password">Password</label>
            <div class="auth-password">
                <input id="signup-password" type="password" name="password" autocomplete="new-password"
                       aria-describedby="signup-password-hint" @error('password') aria-invalid="true" @enderror>
                <button type="button" data-password-toggle aria-controls="signup-password" aria-pressed="false" hidden>Show</button>
            </div>
            <small id="signup-password-hint">Use at least 12 characters.</small>
        </div>
        <div class="auth-field">
            <label for="signup-confirmation">Confirm password</label>
            <input id="signup-confirmation" type="password" name="password_confirmation" autocomplete="new-password">
        </div>
        <button type="submit" class="desk-button auth-submit">Create account</button>
    </form>
    <p class="auth-footer">Already have an account? <a id="signup-signin" href="{{ route($role.'.login') }}">Sign in</a></p>
@endsection
