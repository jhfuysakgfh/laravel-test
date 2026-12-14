@extends('layouts.workspace')

@section('title', 'Student dashboard')

@section('content')
    <header class="desk-heading">
        <div>
            <h1 id="student-heading">Welcome, {{ $user->name }}</h1>
            <p>Pick a class or catch up on your latest learning materials.</p>
        </div>
        <div class="note-actions">
            <a class="desk-button" href="{{ route('student.curriculum-requests.index') }}">Request learning material</a>
            <a class="desk-button" href="{{ route('student.syllabi.index') }}">Upload a required syllabus</a>
        </div>
    </header>

    @include('student.subscription-reminders')

    @if ($preferredSubject)
        <section class="workspace-card" aria-labelledby="preferred-subject">
            <div class="section-heading">
                <h2 id="preferred-subject">{{ $selectedClass->name }} &middot; {{ $preferredSubject->subject->name }}</h2>
                <a href="{{ route('student.subjects.chapters', ['classSubjectId' => $preferredSubject->id]) }}">Open chapters</a>
            </div>
            <p class="empty">
                @if ($subjectTeachers->isNotEmpty())
                    {{ Str::plural('Subject teacher', $subjectTeachers->count()) }} &middot;
                    @foreach ($subjectTeachers as $teacher)
                        {{ $teacher->name }} @include('student.class-start', ['instructor' => $teacher])
                        @unless ($loop->last)<br>@endunless
                    @endforeach
                @else
                    No teacher is listed for this subject yet.
                @endif
            </p>
        </section>
    @endif

    @include('layouts.dashboard-summary', ['metrics' => [
        ['Classes', $classes->count(), 'Explore classes', '#classes-heading', '▦'],
        ['Live class previews', $sessions->count(), 'View full schedule', route('student.live-classes.index'), '◷'],
        ['Available demo videos', count($subjectVideos) + count($generalVideos), 'View demo videos', '#student-videos-heading', '▷'],
        ['Recent notes', $notes->count(), 'Find notes', '#recent-notes-heading', '▤'],
    ]])

    @include('class-chats.dashboard')

    @if($liveClassUpdates->isNotEmpty())
        <section class="workspace-card" aria-labelledby="live-class-updates">
            <h2 id="live-class-updates">Live class updates</h2>
            @foreach($liveClassUpdates as $update)
                <article class="note">
                    <div>
                        <strong>{{ $update->topic }}</strong>
                        <small>
                            @if($update->cancelled_at)
                                Cancelled
                            @else
                                {{ $update->rescheduled_at ? 'Rescheduled' : 'Scheduled' }}
                                &middot;
                                <time datetime="{{ $update->starts_at->toIso8601String() }}">{{ $update->starts_at->timezone(\App\Models\LiveClass::SCHEDULE_TIMEZONE)->format('d M Y, g:i A') }} IST</time>
                            @endif
                        </small>
                    </div>
                </article>
            @endforeach
        </section>
    @endif

    <section class="workspace-card" aria-labelledby="dashboard-live-classes">
        <div class="section-heading">
            <h2 id="dashboard-live-classes">My live classes</h2>
            <a href="{{ route('student.live-classes.index') }}">View full schedule</a>
        </div>
        @forelse($sessions as $session)
            <article class="note">
                @include('live-classes.session-details')
            </article>
        @empty
            <p class="empty">You have no upcoming live class invitations.</p>
        @endforelse
    </section>

    <section class="workspace-card" aria-labelledby="classes-heading">
        <h2 id="classes-heading">Choose a class</h2>
        <div class="class-picker">
            @forelse($classes as $class)
                <a href="{{ route('student.dashboard', ['class_id' => $class->id]) }}"
                   @if($selectedClass?->id === $class->id) aria-current="true" @endif>{{ $class->name }}@if($class->board) &middot; {{ $class->board->name }}@endif</a>
            @empty
                <p class="empty">No active classes are available yet.</p>
            @endforelse
        </div>
    </section>

    @if($selectedClass)
        <section class="workspace-section" aria-labelledby="subjects-heading">
            <h2 id="subjects-heading">Subjects in {{ $selectedClass->name }}</h2>
            <div class="subject-grid">
                @forelse($selectedClass->classSubjects as $classSubject)
                    @php
                        $subject = $classSubject->subject;
                        $icon = match (strtolower($subject->slug ?? '')) {
                            'mathematics', 'maths', 'math' => '∑',
                            'english' => 'Aa',
                            'hindi' => 'अ',
                            'evs' => '↟',
                            default => mb_strtoupper(mb_substr($subject->name, 0, 1)),
                        };
                    @endphp
                    <a class="subject-card" href="{{ route('student.subjects.chapters', ['classSubjectId' => $classSubject->id]) }}">
                        <span class="subject-mark" aria-hidden="true">{{ $icon }}</span>
                        <strong>{{ $subject->name }}</strong>
                        <small>{{ $classSubject->chapters_count }} {{ Str::plural('chapter', $classSubject->chapters_count) }}</small>
                        <span class="subject-arrow" aria-hidden="true">→</span>
                    </a>
                @empty
                    <p class="empty">This class has no active subjects yet.</p>
                @endforelse
            </div>
        </section>
    @endif

    <section class="workspace-card workspace-section student-demos" aria-labelledby="student-videos-heading">
        <div class="section-heading">
            <h2 id="student-videos-heading">Demo videos @if($demoClass) &middot; {{ $demoClass->name }} @endif</h2>
            <div class="note-actions">
                <a href="{{ route('student.demo-videos.index', ['filter' => 'subscribed']) }}">My subscriptions</a>
                <a href="{{ route('student.demo-videos.index') }}">View all demo videos</a>
            </div>
        </div>
        <div class="demo-video-grid">
            @foreach($demoSubjects as $offering)
                @if(isset($subjectVideos[$offering->id]))
                    @include('demo-videos.card', ['video' => $subjectVideos[$offering->id], 'displayOffering' => $offering])
                @else
                    <article class="demo-upcoming">
                        <h3>{{ $offering->subject->name }}</h3>
                        <p class="field-help">{{ $demoClass->name }} &middot; Demo video</p>
                        <div class="demo-preview">
                            <svg width="36" height="36" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="16" cy="16" r="13"/>
                                <path d="M16 8v8l6 3" stroke-linecap="round"/>
                            </svg>
                            <strong>Coming soon</strong>
                        </div>
                    </article>
                @endif
            @endforeach
            @foreach($generalVideos as $video)
                @include('demo-videos.card')
            @endforeach
            @if($demoSubjects->isEmpty() && !$generalVideos)
                <p class="empty">Approved demo videos will appear here when they’re available.</p>
            @endif
        </div>
    </section>

    <section class="workspace-card workspace-section" aria-labelledby="recent-notes-heading">
        <div class="section-heading">
            <h2 id="recent-notes-heading">Recent notes</h2>
            <a href="{{ route('student.notes.index') }}">View all notes</a>
        </div>
        @include('notes.rows')
    </section>
@endsection
