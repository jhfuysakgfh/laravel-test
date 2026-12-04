@extends('layouts.workspace', ['user' => auth()->user()])

@section('title', $chapter->title.' | Lessons')

@section('content')
    <a class="desk-back" href="{{ route('student.subjects.chapters', ['classSubjectId' => $chapter->class_subject_id]) }}">&larr; Back to chapters</a>
    <header class="desk-heading">
        <div>
            <h1>{{ $chapter->title }}</h1>
            <p>{{ $chapter->classSubject->academicClass->name }} &middot; {{ $chapter->classSubject->subject->name }}</p>
            @if ($chapter->description)
                <p>{{ $chapter->description }}</p>
            @endif
        </div>
    </header>

    <section aria-labelledby="lesson-list">
        <h2 id="lesson-list">Available lessons</h2>
        <div class="subject-grid">
            @forelse ($chapter->lessons as $lesson)
                <a class="subject-card" href="{{ route('student.lessons.show', ['lessonId' => $lesson->id]) }}">
                    <small>Lesson {{ $lesson->lesson_number }}</small>
                    <strong>{{ $lesson->title }}</strong>
                    @if ($lesson->description)
                        <small>{{ $lesson->description }}</small>
                    @endif
                    <small>{{ $lesson->estimated_minutes }} {{ Str::plural('minute', $lesson->estimated_minutes) }}</small>
                    <span class="subject-arrow" aria-hidden="true">&rarr;</span>
                </a>
            @empty
                <p class="empty">No published lessons available yet.</p>
            @endforelse
        </div>
    </section>
@endsection
