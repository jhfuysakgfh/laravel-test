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
        @if($accounts->isNotEmpty())
            <div class="directory-scroll" role="region" aria-label="{{ $heading }} directory" tabindex="0">
                <table class="directory-table" aria-label="{{ $heading }}">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Email</th>
                            <th scope="col">{{ $role === 'teacher' ? 'Classes taught' : 'Class' }}</th>
                            <th scope="col">Board</th>
                            <th scope="col">Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($accounts as $account)
                            <tr>
                                <th scope="row">{{ $account->name }}</th>
                                <td>{{ $account->email }}</td>
                                <td>{{ ($role === 'teacher' ? $teacherClasses->get($account->id) : $account->preferredClass?->name) ?? 'Not listed' }}</td>
                                <td>{{ $account->board ?? 'Not listed' }}</td>
                                <td>
                                    @if($account->created_at)
                                        <time datetime="{{ $account->created_at->toIso8601String() }}">{{ $account->created_at->timezone('Asia/Kolkata')->format('d M Y') }}</time>
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="empty">{{ $search === '' ? 'No registered '.strtolower($heading).' yet.' : 'No accounts match your search.' }}</p>
        @endif

        @if($accounts->hasPages())
            {{ $accounts->links('pagination::simple-bootstrap-5') }}
        @endif
    </section>
@endsection
