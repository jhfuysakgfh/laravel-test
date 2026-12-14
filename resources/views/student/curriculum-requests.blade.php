@extends('layouts.workspace')

@section('title', 'Curriculum requests')

@section('content')
    <a class="desk-back" href="{{ route('student.dashboard') }}">&larr; Back to classes</a>
    <header class="desk-heading">
        <h1>Curriculum requests</h1>
        <a href="{{ route('student.syllabi.index') }}">Upload a required syllabus for teachers</a>
    </header>

    <section class="workspace-card" aria-labelledby="new-request">
        <h2 id="new-request">Request learning material</h2>
        <p class="empty">Choose one curriculum and subject, then add the chapters you need.</p>
        <p>All teachers and admins can see your request and details. Please leave out personal contact information.</p>
        <form class="note-form curriculum-request-form" method="POST" action="{{ route('student.curriculum-requests.store') }}" novalidate>
            @csrf
            <div class="curriculum-request-grid">
                <div class="curriculum-request-field">
                    <label for="request-curriculum">Curriculum or board and class</label>
                    <input id="request-curriculum" name="curriculum" value="{{ old('curriculum', collect([$class?->board?->name, $class?->name])->filter()->implode(' ')) }}"
                           placeholder="e.g. CBSE Class 8" @error('curriculum') aria-invalid="true" @enderror>
                </div>

                <div class="curriculum-request-field">
                    <label for="request-subject">Subject</label>
                    <input id="request-subject" name="subject" value="{{ old('subject', $subject?->subject?->name) }}"
                           placeholder="e.g. Mathematics" @error('subject') aria-invalid="true" @enderror>
                </div>
            </div>

            <div class="curriculum-request-field">
                <div class="curriculum-request-grid">
                    <div>
                        <label for="request-chapter">Chapter name</label>
                        <input id="request-chapter" name="chapter" value="{{ old('chapter') }}"
                               placeholder="e.g. Linear equations" @error('chapter') aria-invalid="true" @enderror>
                    </div>
                    <div id="additional-chapters" data-limit="{{ \App\Models\StudentCurriculumRequest::MAX_ITEMS - 1 }}">
                        @foreach (array_slice((array) old('additional_chapters', []), 0, \App\Models\StudentCurriculumRequest::MAX_ITEMS - 1, true) as $index => $chapter)
                            @if (is_int($index) && $index >= 0)
                                @include('student.curriculum-request-chapter', ['index' => $index, 'chapter' => $chapter])
                            @endif
                        @endforeach
                    </div>
                </div>
                <template id="additional-chapter-template">
                    @include('student.curriculum-request-chapter', ['index' => null, 'chapter' => null])
                </template>
                <button id="append-chapter" type="button" class="desk-button" hidden>Add another chapter</button>
            </div>

            <div class="curriculum-request-field">
                <label for="request-details">Additional details (optional)</label>
                <textarea id="request-details" name="details" rows="3"
                          @error('details') aria-invalid="true" @enderror>{{ old('details') }}</textarea>
            </div>

            <button type="submit" class="desk-button">Send request</button>
        </form>
    </section>

    <section class="workspace-card" aria-labelledby="my-requests">
        <h2 id="my-requests">My requests</h2>
        @forelse ($requests as $curriculumRequest)
            <article class="note">
                <div>
                    <strong>{{ $curriculumRequest->chapter }}</strong>
                    <small>{{ $curriculumRequest->curriculum }} &middot; {{ $curriculumRequest->subject }}</small>
                </div>
                <span class="demo-status">{{ \App\Models\StudentCurriculumRequest::STATUSES[$curriculumRequest->status] }}</span>
            </article>
        @empty
            <p class="empty">You haven’t submitted any curriculum requests yet.</p>
        @endforelse
        @if ($requests->hasPages())
            {{ $requests->links('pagination::simple-bootstrap-5') }}
        @endif
    </section>

    <script src="{{ asset('curriculum-requests.js') }}" defer></script>
@endsection
