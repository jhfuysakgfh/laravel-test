<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    <link rel="stylesheet" href="{{ asset('admin.css') }}">
    <link rel="stylesheet" href="{{ asset('learning-desk.css') }}">
    @yield('styles')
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
