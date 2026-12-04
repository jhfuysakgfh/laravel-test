@extends('layouts.app')

@section('title', 'Learning Portal')

@section('content')
    <section class="desk-heading">
        <div>
            <h1>Learning Portal</h1>
            <p>Access your classes, teaching materials, and live sessions.</p>
        </div>
    </section>

    @auth
        <a class="desk-button" href="{{ route(auth()->user()->role.'.dashboard') }}">Go to your dashboard</a>
    @else
        <nav class="desk-summary" aria-label="Sign-in options">
            <a class="desk-metric" href="{{ route('student.login') }}">
                <h2>Students</h2>
                <span>Browse lessons and join live classes.</span>
                <span class="desk-metric-action">Student sign-in &rarr;</span>
            </a>
            <a class="desk-metric" href="{{ route('teacher.login') }}">
                <h2>Teachers</h2>
                <span>Share resources and schedule classes.</span>
                <span class="desk-metric-action">Teacher sign-in &rarr;</span>
            </a>
            <a class="desk-metric" href="{{ route('admin.login') }}">
                <h2>Administrators</h2>
                <span>Manage accounts and learning resources.</span>
                <span class="desk-metric-action">Admin sign-in &rarr;</span>
            </a>
        </nav>
        <p>New to the portal? <a href="{{ route('register') }}">Create an account</a></p>
    @endauth
@endsection
