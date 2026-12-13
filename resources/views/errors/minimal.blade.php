@extends('layouts.app')

@section('content')
    <section class="card">
        <h1>@yield('code') &middot; @yield('title')</h1>
        @if ($__env->yieldContent('message') !== $__env->yieldContent('title'))
            <p>@yield('message')</p>
        @endif
        <p><a class="desk-button" href="{{ url('/') }}">Return to {{ config('app.name') }}</a></p>
    </section>
@endsection
