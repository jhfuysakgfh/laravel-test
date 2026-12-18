@extends('layouts.admin')

@section('title', 'Student curriculum requests')

@section('content')
    <header class="desk-heading">
        <div>
            <h1>Student curriculum requests</h1>
            <p>Review requests and update their status as you work on them.</p>
        </div>
    </header>

    <section class="card" aria-labelledby="admin-create-request-heading">
        <h2 id="admin-create-request-heading">Request a demo topic</h2>
        <p>Add a topic request as admin. Teachers will see it with student requests.</p>
        <form class="note-form" method="POST" action="{{ route('admin.student-curriculum-requests.store') }}">
            @csrf
            <label for="request-curriculum">Curriculum or board and class</label>
            <input id="request-curriculum" name="curriculum" value="{{ old('curriculum') }}" maxlength="150" placeholder="e.g. CBSE Class 8" required>
            <label for="request-subject">Subject</label>
            <input id="request-subject" name="subject" value="{{ old('subject') }}" maxlength="150" placeholder="e.g. Mathematics" required>
            <label for="request-chapter">Demo topic</label>
            <input id="request-chapter" name="chapter" value="{{ old('chapter') }}" maxlength="180" required>
            <label for="request-details">Additional details (optional)</label>
            <textarea id="request-details" name="details" rows="3" maxlength="1000">{{ old('details') }}</textarea>
            <button type="submit" class="desk-button">Add demo topic request</button>
        </form>
    </section>

    @forelse ($requests as $curriculumRequest)
        <article class="card">
            <h2>{{ $curriculumRequest->chapter }}</h2>
            <p class="intro">{{ $curriculumRequest->curriculum }} &middot; {{ $curriculumRequest->subject }}</p>
            <p>{{ $curriculumRequest->student->role === 'admin' ? 'Requested by admin' : $curriculumRequest->student->name }} &middot;
                <time datetime="{{ $curriculumRequest->created_at->toDateString() }}">{{ $curriculumRequest->created_at->format('d M Y') }}</time>
            </p>
            @if ($curriculumRequest->details)
                <p class="curriculum-request-details">{{ $curriculumRequest->details }}</p>
            @endif
            <form class="curriculum-request-status" method="POST" action="{{ route('admin.student-curriculum-requests.update', $curriculumRequest) }}">
                @csrf
                @method('PATCH')
                <label for="status-{{ $curriculumRequest->id }}">Status</label>
                <select id="status-{{ $curriculumRequest->id }}" name="status">
                    @foreach (\App\Models\StudentCurriculumRequest::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected($curriculumRequest->status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="desk-button">Update status</button>
            </form>
        </article>
    @empty
        <p class="empty">No demo topic requests yet.</p>
    @endforelse
    @if ($requests->hasPages())
        {{ $requests->links('pagination::simple-bootstrap-5') }}
    @endif
@endsection
