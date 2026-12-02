@extends('layouts.admin')

@section('title', 'Overview')

@section('content')
    <header class="admin-overview">
        <div>
            <h1>Dashboard overview</h1>
            <p class="intro">Monitor accounts, resources, and live classes.</p>
        </div>
        <div class="actions" aria-label="Account actions">
            <a class="action" href="{{ route('admin.accounts.create', ['role' => 'teacher']) }}">Add teacher</a>
            <a class="action" href="{{ route('admin.accounts.create', ['role' => 'student']) }}">Add student</a>
        </div>
    </header>

    <section class="summary" aria-label="Platform totals">
        <a class="metric" href="{{ route('admin.notes.index') }}">
            Teacher notes
            <strong>{{ $totalNotes }}</strong>
        </a>
        <div class="metric">
            Students
            <strong>{{ $totalStudents }}</strong>
        </div>
        <div class="metric">
            Teachers
            <strong>{{ $totalTeachers }}</strong>
        </div>
        <div class="metric">
            Classes
            <strong>{{ $totalClasses }}</strong>
        </div>
        <div class="metric">
            Lessons
            <strong>{{ $totalLessons }}</strong>
        </div>
        <a class="metric" href="{{ route('admin.demo-videos.index') }}">
            Demo videos
            <strong>{{ $reviewCounts->sum() }}</strong>
        </a>
        <div class="metric">
            Demo video subscriptions
            <strong>{{ $totalSubscriptions }}</strong>
        </div>
        <a class="metric" href="{{ route('admin.live-classes.index') }}">
            Upcoming and live classes
            <strong>{{ $totalLiveClasses }}</strong>
        </a>
    </section>

    <div class="admin-activity">
        <section class="card" aria-labelledby="demo-review-heading">
            <h2 id="demo-review-heading">Demo video review</h2>
            @php($reviewLabels = \App\Models\DemoVideo::REVIEW_LABELS)
            <dl class="review-counts">
                @foreach($reviewLabels as $status => $label)
                    <div>
                        <dt>{{ $label }}</dt>
                        <dd>{{ $reviewCounts->get($status, 0) }}</dd>
                    </div>
                @endforeach
            </dl>
            <h3>Recent review activity</h3>
            @forelse($reviewAttention as $video)
                <div class="note">
                    <div>
                        <strong>{{ $video->title }}</strong>
                        <small>{{ $video->uploader?->name ?? 'Former teacher' }} · {{ $reviewLabels[$video->review_status] }}</small>
                    </div>
                    @if($video->review_message)
                        <small>{{ $video->review_message }}</small>
                    @endif
                </div>
            @empty
                <p class="empty">No pending, rejected, or unavailable reviews.</p>
            @endforelse
        </section>

        <section class="card" aria-labelledby="live-schedule-heading">
            <h2 id="live-schedule-heading">Live class schedule</h2>
            @forelse($upcomingClasses as $session)
                <div class="note">
                    <div>
                        <strong>{{ $session->topic }}</strong>
                        <small>{{ $session->classSubject?->academicClass?->name }} · {{ $session->classSubject?->subject?->name }} · {{ $session->teacher?->name }}</small>
                    </div>
                    <time datetime="{{ $session->starts_at->toIso8601String() }}">{{ $session->starts_at->timezone(\App\Models\LiveClass::SCHEDULE_TIMEZONE)->format('d M Y, g:i A') }} IST</time>
                </div>
            @empty
                <p class="empty">No upcoming or ongoing classes.</p>
            @endforelse
        </section>
    </div>
@endsection
