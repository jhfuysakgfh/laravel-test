@extends('layouts.app')

@section('title', 'Home | Laravel Store')

@section('content')

    <h1>Welcome to Laravel Store</h1>

    <p>Your Laravel 12 application is ready.</p>

    <p>Explore our products and make secure payments using Razorpay.</p>

    <p><a href="{{ route('teacher.login') }}">Teacher sign-in</a></p>

@endsection
