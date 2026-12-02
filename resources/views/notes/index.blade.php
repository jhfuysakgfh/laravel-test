@extends($user->role === 'admin' ? 'layouts.admin' : 'layouts.workspace')

@section('title', 'Notes')

@section('content')
    <h1>{{ $user->role === 'admin' ? 'Teacher notes' : 'Notes library' }}</h1>

    <section class="{{ $user->role === 'admin' ? 'card' : 'workspace-card' }}">
        <h2>Available notes</h2>
        @include('notes.search')
        @include('notes.rows', ['emptyMessage' => $search !== '' ? 'No notes match your search.' : 'No notes uploaded yet.'])
        @if($notes->hasPages())
            {{ $notes->links('pagination::simple-bootstrap-5') }}
        @endif
    </section>
@endsection
