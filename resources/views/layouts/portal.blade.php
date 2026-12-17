<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="{{ asset('seekhoza.png') }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f5f6fb; color: #242646; font: 1rem/1.5 system-ui, sans-serif; }
        header { background: #292554; color: white; }
        header a { color: white; }
        .shell { max-width: 65rem; margin: auto; padding: 1rem 1.25rem; }
        .nav { display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; }
        h1, h2 { line-height: 1.2; }
        h1 { margin: 1rem 0; }
        h2 { font-size: 1.2rem; margin: 0 0 1rem; }
        a { color: #4537a6; }
        .card { margin: 1rem 0; padding: 1.25rem; background: white; border: 1px solid #e2e3f0; border-radius: .75rem; }
        .login { max-width: 27rem; }
        label { display: block; margin-bottom: 1rem; }
        input { display: block; width: 100%; margin-top: .25rem; padding: .65rem; border: 1px solid #9c9eb4; border-radius: .4rem; font: inherit; }
        button { padding: .55rem .85rem; border: 0; border-radius: .4rem; background: #4537a6; color: white; cursor: pointer; font: inherit; }
        :focus-visible { outline: 3px solid #806ae9; outline-offset: 3px; }
        .success { padding: .75rem; background: #dff5e8; color: #1c5638; }
        .errors { padding: .75rem .75rem .75rem 2rem; background: #feeaea; color: #861818; }
        .note { display: flex; align-items: baseline; justify-content: space-between; gap: 1rem; flex-wrap: wrap; padding: .75rem 0; border-top: 1px solid #e2e3f0; }
        .note strong { overflow-wrap: anywhere; }
        .note small { display: block; color: #555775; }
    </style>
</head>
<body>
    <header>
        <div class="shell nav">
            <a href="{{ url('/') }}">@include('layouts.logo') {{ config('app.name') }}</a>
            @yield('navigation')
        </div>
    </header>
    <main class="shell">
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
</body>
</html>
