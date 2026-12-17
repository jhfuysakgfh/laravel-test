<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="{{ asset('seekhoza.png') }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    <link rel="stylesheet" href="{{ asset('admin.css') }}">
    <link rel="stylesheet" href="{{ asset('learning-desk.css') }}">
    @yield('styles')
    <meta name="p:domain_verify" content="30004df7d7f2c2e8e5e8bc6cd10f61d5"/>
</head>
<body class="desk-public @yield('body-class')">
    <a class="skip-link" href="#main">Skip to content</a>
    @include('layouts.public-header')
    <main class="shell" id="main">
        @yield('content')
    </main>
    @yield('scripts')
</body>
</html>
