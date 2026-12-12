@extends('layouts.workspace')

@section('title', 'Syllabus requests')

@section('content')
    <header class="desk-heading">
        <div>
            <a href="{{ route($user->role.'.dashboard') }}">Back to dashboard</a>
            <h1>Syllabus requests</h1>
        </div>
    </header>

    @if($user->role === 'student')
        <section class="workspace-card" aria-labelledby="syllabus-upload">
            <h2 id="syllabus-upload">Upload a required syllabus</h2>
            <p>All teachers can download the PDF. Remove personal information before uploading.</p>
            <form class="note-form" method="POST" enctype="multipart/form-data" action="{{ route('student.syllabi.store') }}">
                @csrf
                <label for="syllabus-title">Class and subject</label>
                <input id="syllabus-title" name="title" value="{{ old('title') }}" maxlength="150" required>
                <label for="required-syllabus">Syllabus PDF (up to 10 MB)</label>
                <input id="required-syllabus" type="file" name="syllabus" accept=".pdf,application/pdf" required>
                <button class="workspace-button" type="submit">Share with teachers</button>
            </form>
        </section>
    @endif

    <section class="workspace-card" aria-labelledby="submitted-syllabi">
        <h2 id="submitted-syllabi">{{ $user->role === 'teacher' ? 'Syllabi requested by students' : 'Your uploaded syllabi' }}</h2>
        @forelse($syllabi as $syllabus)
            <article class="note">
                <strong>{{ $syllabus->title }}</strong>
                <a href="{{ route($user->role.'.syllabi.download', $syllabus->id) }}">Download syllabus</a>
            </article>
        @empty
            <p>No syllabi have been submitted.</p>
        @endforelse
        {{ $syllabi->links('pagination::simple-bootstrap-5') }}
    </section>
@endsection
