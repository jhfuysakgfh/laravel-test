<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('admin.css') }}">
    <link rel="stylesheet" href="{{ asset('learning-desk.css') }}">
    <link rel="stylesheet" href="{{ asset('portal-auth.css') }}">
    <script src="{{ asset('portal-auth.js') }}" defer></script>
    @hasSection('auth-class')
        <link rel="stylesheet" href="{{ asset('admin-login.css') }}">
    @endif
</head>
<body class="desk-public portal-auth @yield('auth-class')">
    <a class="skip-link" href="#auth-main">Skip to form</a>
    @unless(View::hasSection('auth-class'))
        @include('layouts.public-header')
    @endunless
    <main id="auth-main" class="auth-shell" tabindex="-1">
        <div class="auth-panel">
            @hasSection('auth-class')
                <a href="{{ url('/') }}" class="campus-brand">
                    <svg width="34" height="34" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 7q7-2 14 3 7-5 14-3v18q-7-2-14 2-7-4-14-2zM16 10v17M7 3l9 3 9-3"/>
                    </svg>
                    {{ config('app.name') }}
                </a>
            @endif
            @yield('panel')
        </div>
        <section class="auth-card" aria-labelledby="auth-title">
            @yield('heading')
            @if (session('success'))
                <p class="success" role="status">{{ session('success') }}</p>
            @endif
            @if ($errors->any())
                <ul class="errors" role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            @yield('form')
        </section>
    </main>
</body>
</html>
