<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="{{ asset('seekhoza.png') }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('admin.css') }}">
    <link rel="stylesheet" href="{{ asset('learning-desk.css') }}">
    @stack('styles')
</head>
<body class="workspace-admin">
    <a class="skip-link" href="#main">Skip to content</a>
    <div class="admin-layout">
        <aside class="sidebar">
            <a class="brand" href="{{ route('admin.dashboard') }}">
                @include('layouts.logo')
                <span>{{ config('app.name') }}</span>
            </a>

            <button class="portal-nav-toggle" type="button" aria-expanded="false" aria-controls="portal-navigation" hidden>Menu</button>
            <nav id="portal-navigation" class="sidebar-nav" aria-label="Admin navigation">
                @foreach([
                    'admin.dashboard' => ['Overview', '▦'],
                    'admin.teachers.index' => ['Teachers', '◉'],
                    'admin.students.index' => ['Students', '◉'],
                    'admin.student-curriculum-requests.index' => ['Student requests', '▤'],
                    'admin.notes.index' => ['Teacher notes', '▤'],
                    'admin.demo-videos.index' => ['Demo videos', '▶'],
                    'admin.live-classes.index' => ['Live classes', '◷'],
                    'admin.marketplace.index' => ['Marketplace', '▤'],
                    'admin.earnings.index' => ['Earnings', '₹'],
                    'admin.payouts.index' => ['Monthly payouts', '₹'],
                    'admin.referral-withdrawals.index' => ['Referral withdrawals', '₹'],
                ] as $route => [$label, $icon])
                    <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif>
                        <span class="nav-icon" aria-hidden="true">{{ $icon }}</span>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        </aside>

        <div class="admin-main">
            <header class="topbar">
                <span class="workspace-label">Admin workspace</span>
                <div class="account">
                    @include('layouts.notification-bell')
                    <span class="account-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="account-name">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="sign-out">Sign out</button>
                    </form>
                </div>
            </header>

            <main id="main" class="shell">
                @if(session('success'))
                    <p class="success" role="status">{{ session('success') }}</p>
                @endif
                @if($errors->any())
                    <ul class="errors" role="alert">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
    <script src="{{ asset('portal-navigation.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
