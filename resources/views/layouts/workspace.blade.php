<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="{{ asset('seekhoza.png') }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('workspace.css') }}">
    <link rel="stylesheet" href="{{ asset('learning-desk.css') }}">
    @stack('styles')
</head>
<body class="workspace-{{ $user->role }}">
    <a class="skip-link" href="#main">Skip to content</a>
    <header class="workspace-header">
        <div class="workspace-width workspace-nav">
            <div class="workspace-header-label">{{ ucfirst($user->role) }} workspace</div>
            <div class="workspace-account">
                    @include('layouts.notification-bell')
                <span class="workspace-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <span class="workspace-name">{{ $user->name }}</span>
                <form method="POST" action="{{ route($user->role.'.logout') }}">
                    @csrf
                    <button class="workspace-signout" type="submit">Sign out</button>
                </form>
            </div>
        </div>
    </header>

    <aside class="workspace-sidebar">
        <a class="workspace-brand" href="{{ route($user->role.'.dashboard') }}">
            @include('layouts.logo') {{ config('app.name') }}
        </a>
        <button class="portal-nav-toggle" type="button" aria-expanded="false" aria-controls="portal-navigation" hidden>Menu</button>
        <nav id="portal-navigation" aria-label="{{ ucfirst($user->role) }} navigation">
            <a href="{{ route($user->role.'.dashboard') }}"
               @if(request()->routeIs($user->role.'.dashboard')) aria-current="page"
               @elseif(request()->routeIs('student.subjects.*', 'student.chapters.*', 'student.lessons.*')) aria-current="true"
               @endif><span class="nav-icon" aria-hidden="true">&#9638;</span>{{ $user->role === 'teacher' ? 'Dashboard' : 'Classes' }}</a>
            <a href="{{ route($user->role.'.marketplace.index') }}"
               @if(request()->routeIs($user->role.'.marketplace.*')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">&#9707;</span>Courses</a>
            @if($user->role === 'teacher')
                <a href="{{ route('teacher.student-curriculum-requests.index') }}"
                   @if(request()->routeIs('teacher.student-curriculum-requests.index')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">&#9636;</span>Student requests</a>
                <a href="{{ route('teacher.earnings.index') }}" @if(request()->routeIs('teacher.earnings.index')) aria-current="page" @endif>
                    <span class="nav-icon" aria-hidden="true">₹</span>Earnings
                </a>
            @endif
            <a href="{{ route($user->role.'.notes.index') }}{{ $user->role === 'teacher' ? '#file-manager' : '' }}"
               @if(request()->routeIs($user->role.'.notes.index')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">&#9636;</span>Notes</a>
            <a href="{{ route($user->role.'.demo-videos.index') }}"
               @if(request()->routeIs($user->role.'.demo-videos.index')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">&#9655;</span>Demo videos</a>
            @if(!request()->routeIs('teacher.dashboard') || $hasApprovedTeachingDemo || $sessions->isNotEmpty())
                <a href="{{ route($user->role.'.live-classes.index') }}"
                   @if(request()->routeIs($user->role.'.live-classes.index')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">&#9687;</span>Live classes</a>
            @endif
            <a href="{{ route($user->role.'.class-chats.index') }}"
               @if(request()->routeIs($user->role.'.class-chats.*')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">&#9993;</span>Chat</a>
            @if (in_array($user->role, ['student', 'teacher'], true))
                <a href="{{ route($user->role.'.referrals.index') }}"
                   @if(request()->routeIs($user->role.'.referrals.*')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">₹</span>Refer &amp; earn</a>

            @endif
            @if ($user->role === 'student')
                <a href="{{ route('student.curriculum-requests.index') }}"
                   @if(request()->routeIs('student.curriculum-requests.*')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">&#9636;</span>Curriculum requests</a>
            @endif
        </nav>
    </aside>

    <main id="main" class="workspace-width workspace-main">
        @if(session('success'))
            <p class="workspace-success" role="status">{{ session('success') }}</p>
        @endif
        @if($errors->any())
            <ul class="workspace-errors" role="alert">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        @yield('content')
    </main>
    <script src="{{ asset('portal-navigation.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
