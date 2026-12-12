@extends('layouts.admin')

@php($heading = $role === 'teacher' ? 'Teachers' : 'Students')
@php($index = $role === 'teacher' ? 'admin.teachers.index' : 'admin.students.index')

@section('title', $heading)

@section('content')
    <h1>{{ $heading }}</h1>
    <section class="card" aria-label="{{ $heading }} account directory">
        <form class="notes-search" method="GET" action="{{ route($index) }}">
            <label for="account-search">Search by name or email</label>
            <input id="account-search" type="search" name="q" value="{{ $search }}" maxlength="150">
            <button type="submit">Search</button>
            @if($search !== '')
                <a href="{{ route($index) }}">Clear search</a>
            @endif
        </form>

        <p>{{ number_format($accounts->total()) }} {{ Str::plural('account', $accounts->total()) }}</p>
        @forelse($accounts as $account)
            <article class="note account-directory-entry">
                <div>
                    <strong>{{ $account->name }}</strong>
                    <small>{{ $account->email }}</small>
                </div>
                @if($account->created_at)
                    <span>Joined <time datetime="{{ $account->created_at->toIso8601String() }}">{{ $account->created_at->timezone('Asia/Kolkata')->format('d M Y') }}</time></span>
                @endif
            </article>
        @empty
            <p class="empty">{{ $search === '' ? 'No registered '.strtolower($heading).' yet.' : 'No accounts match your search.' }}</p>
        @endforelse

        @if($accounts->hasPages())
            {{ $accounts->links('pagination::simple-bootstrap-5') }}
        @endif
    </section>
@endsection
