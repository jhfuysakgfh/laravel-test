@extends('layouts.portal')

@section('title', 'Teacher sign-in')

@section('content')
    <div class="card login">
        <h1>Teacher sign-in</h1>
        <form method="POST" action="{{ route('teacher.login.submit') }}">
            @csrf
            <label>Email
                <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required>
            </label>
            <label>Password
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <button type="submit">Sign in</button>
        </form>
    </div>
@endsection
