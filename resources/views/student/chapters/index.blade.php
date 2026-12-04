@extends('layouts.workspace', ['user' => auth()->user()])

@section('title', $classSubject->subject->name.' | Chapters')

@section('content')
    <a class="desk-back" href="{{ route('student.dashboard', ['class_id' => $classSubject->class_id]) }}">&larr; Back to dashboard</a>
    <header class="desk-heading">
        <div>
            <h1>{{ $classSubject->subject->name }}</h1>
            <p>{{ $classSubject->academicClass->name }}</p>
        </div>
    </header>

    <section aria-labelledby="chapter-list">
        <h2 id="chapter-list">Available chapters</h2>
        <div class="subject-grid">
            @forelse ($classSubject->chapters as $chapter)
                <a class="subject-card" href="{{ route('student.chapters.lessons', ['chapterId' => $chapter->id]) }}">
                    <span class="subject-mark" aria-label="Chapter {{ $chapter->chapter_number }}">{{ $chapter->chapter_number }}</span>
                    <strong>{{ $chapter->title }}</strong>
                    @if ($chapter->description)
                        <small>{{ $chapter->description }}</small>
                    @endif
                    <small>{{ $chapter->lessons_count }} {{ Str::plural('lesson', $chapter->lessons_count) }}</small>
                    <span class="subject-arrow" aria-hidden="true">&rarr;</span>
                </a>
            @empty
                <p class="empty">No published chapters are available for this subject yet.</p>
            @endforelse
        </div>
    </section>
@endsection
