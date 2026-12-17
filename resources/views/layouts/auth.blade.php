<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="{{ asset('seekhoza.png') }}">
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
                    @include('layouts.logo')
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
