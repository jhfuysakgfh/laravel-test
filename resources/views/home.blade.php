@extends('layouts.app')

@section('title', config('app.name'))
@section('body-class', 'portal-home')

@section('content')
    <section class="portal-home-intro" aria-labelledby="portal-home-title">
        <h1 id="portal-home-title">Welcome to {{ config('app.name') }}</h1>
        <p>Find lessons, share notes and join live classes in one place.</p>
    </section>

    @auth
        <a class="desk-button" href="{{ route(auth()->user()->role.'.dashboard') }}">Go to your dashboard</a>
    @else
        <nav class="portal-home-options" aria-label="Sign-in options">
            <a class="desk-metric portal-home-option" href="{{ route('student.login') }}">
                <div>
                    <h2>Students</h2>
                    <p>Browse lessons and join live classes.</p>
                    <span class="desk-metric-action">Student sign-in <span aria-hidden="true">&rarr;</span></span>
                </div>
                <img src="{{ asset('signup-classroom.png') }}" width="1254" height="1254" alt="">
            </a>
            <a class="desk-metric portal-home-option" href="{{ route('teacher.login') }}">
                <div>
                    <h2>Teachers</h2>
                    <p>Share resources and schedule classes.</p>
                    <span class="desk-metric-action">Teacher sign-in <span aria-hidden="true">&rarr;</span></span>
                </div>
                <img src="{{ asset('signup-teacher.png') }}" width="1254" height="1254" alt="">
            </a>
        </nav>
        <div class="portal-home-signup">
            <p>New to the portal?</p>
            <a class="desk-button" href="{{ route('register') }}">Create an account</a>
        </div>
    @endauth
@endsection
