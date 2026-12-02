@extends('layouts.admin')

@section('title', 'Create an account')

@section('content')
    <a class="account-back" href="{{ route('admin.dashboard') }}">← Back to overview</a>

    <div @class(['account-setup', 'account-setup--student' => $role === 'student'])>
        <form class="account-form" method="POST" action="{{ route('admin.accounts.store') }}">
            @csrf
            <h1>Create an account</h1>

            <label class="account-role">Account role
                <select name="role" id="account-role" @if($errors->has('role')) aria-invalid="true" @endif required>
                    <option value="" @selected($role === null) disabled>Choose a role</option>
                    @foreach($roles as $option)
                        <option value="{{ $option }}" @selected($role === $option)>{{ ucfirst($option) }}</option>
                    @endforeach
                </select>
            </label>

            <fieldset class="account-fields">
                <legend>Profile</legend>
                <label>Full name
                    <input name="name" value="{{ old('name') }}" autocomplete="off" maxlength="255" @if($errors->has('name')) aria-invalid="true" @endif required>
                </label>
                <label>Email address
                    <input type="email" name="email" value="{{ old('email') }}" autocomplete="off" maxlength="255" @if($errors->has('email')) aria-invalid="true" @endif required>
                </label>
            </fieldset>

            <fieldset class="account-fields">
                <legend>Sign-in details</legend>
                <div>
                    <label for="new-account-password">Password</label>
                    <div class="password-field">
                        <input id="new-account-password" type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" aria-describedby="password-length" @if($errors->has('password')) aria-invalid="true" @endif required>
                        <button type="button" class="password-toggle" aria-controls="new-account-password" hidden>Show</button>
                    </div>
                    <small id="password-length">Use 12–72 characters.</small>
                </div>
                <label>Confirm password
                    <input type="password" name="password_confirmation" autocomplete="new-password" maxlength="72" required>
                </label>
            </fieldset>

            <div class="account-form-actions">
                <button type="submit">Create account</button>
                <a href="{{ route('admin.dashboard') }}">Cancel</a>
            </div>
        </form>

        <aside class="account-access" aria-labelledby="account-access-heading">
            <div class="access-art" aria-hidden="true">
                <span class="access-ring"></span>
                <span class="access-monogram">{{ $role ? strtoupper($role[0]) : '+' }}</span>
            </div>
            <h2 id="account-access-heading">Account access</h2>
            <p data-role-access="" @if($role !== null) hidden @endif>Choose a role to see what the account can access.</p>
            <div data-role-access="teacher" @if($role !== 'teacher') hidden @endif>
                <ul>
                    <li>Upload PDF notes for students.</li>
                    <li>View and download their own uploads.</li>
                </ul>
                <a href="{{ route('teacher.login') }}">Open teacher sign-in <span aria-hidden="true">↗</span></a>
            </div>
            <div data-role-access="student" @if($role !== 'student') hidden @endif>
                <ul>
                    <li>Browse classes and lessons.</li>
                    <li>Download notes shared by teachers.</li>
                </ul>
                <a href="{{ route('student.login') }}">Open student sign-in <span aria-hidden="true">↗</span></a>
            </div>
        </aside>
    </div>

    <script>
        const rolePicker = document.getElementById('account-role');
        const accountSetup = document.querySelector('.account-setup');
        function showRoleAccess() {
            const role = rolePicker.value;
            accountSetup.classList.toggle('account-setup--student', role === 'student');
            accountSetup.querySelector('.access-monogram').textContent = role ? role[0].toUpperCase() : '+';
            accountSetup.querySelectorAll('[data-role-access]').forEach(panel => {
                panel.hidden = panel.dataset.roleAccess !== role;
            });
        }
        rolePicker.addEventListener('change', showRoleAccess);
        showRoleAccess();

        const passwordToggle = document.querySelector('.password-toggle');
        const passwordInput = document.getElementById(passwordToggle.getAttribute('aria-controls'));
        passwordToggle.hidden = false;
        passwordToggle.setAttribute('aria-label', 'Show password');
        passwordToggle.addEventListener('click', () => {
            const reveal = passwordInput.type === 'password';
            passwordInput.type = reveal ? 'text' : 'password';
            passwordToggle.textContent = reveal ? 'Hide' : 'Show';
            passwordToggle.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
        });
    </script>
@endsection
