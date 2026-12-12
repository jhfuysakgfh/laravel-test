@extends('layouts.admin')

@section('title', 'Live classes')

@section('content')
    <h1>Live classes</h1>
    @include('live-classes.contact-alerts', ['role' => 'admin'])
    <p class="intro">{{ number_format($sessions->total()) }} {{ Str::plural('session', $sessions->total()) }} across all teachers.</p>

    <section class="card" aria-labelledby="admin-live-schedule">
        <h2 id="admin-live-schedule">Class schedule and history</h2>
        @forelse($sessions as $session)
            @php
                $status = match (true) {
                    $session->cancelled_at !== null => 'Cancelled',
                    $now->gte($session->ends_at) => 'Ended',
                    $now->gte($session->starts_at) => 'Scheduled window open',
                    default => 'Upcoming',
                };
            @endphp
            <article class="note">
                <div>
                    <strong>{{ $session->topic }}</strong>
                    <small>{{ $session->classSubject->academicClass->name }} · {{ $session->classSubject->subject->name }} · {{ $session->teacher->name }}</small>
                    <small>
                        <time datetime="{{ $session->starts_at->toIso8601String() }}">{{ $session->starts_at->timezone(\App\Models\LiveClass::SCHEDULE_TIMEZONE)->format('d M Y, g:i A') }} IST</time>
                        · {{ (int) $session->starts_at->diffInMinutes($session->ends_at) }} minutes
                        · {{ $session->audienceCount() }} {{ $session->demo_video_id ? Str::plural('subscriber', $session->audienceCount()) : 'invited' }}
                    </small>
                </div>
                <div class="note-actions">
                    <span class="admin-status">{{ $status }}</span>
                    @if($session->cancelled_at === null && $now->lt($session->ends_at))
                        <a href="{{ route('admin.live-classes.join', $session) }}" target="_blank" rel="noopener noreferrer">Open meeting <small>(new tab)</small></a>
                    @endif
                </div>
            </article>
        @empty
            <p class="empty">No live classes have been scheduled yet.</p>
        @endforelse
        @if($sessions->hasPages())
            {{ $sessions->links('pagination::simple-bootstrap-5') }}
        @endif
    </section>
@endsection
