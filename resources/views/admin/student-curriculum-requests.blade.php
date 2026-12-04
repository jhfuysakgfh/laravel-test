@extends('layouts.admin')

@section('title', 'Student curriculum requests')

@section('content')
    <header class="desk-heading">
        <div>
            <h1>Student curriculum requests</h1>
            <p>Review requests and update their status as you work on them.</p>
        </div>
    </header>

    @forelse ($requests as $curriculumRequest)
        <article class="card">
            <h2>{{ $curriculumRequest->chapter }}</h2>
            <p class="intro">{{ $curriculumRequest->curriculum }} &middot; {{ $curriculumRequest->subject }}</p>
            <p>{{ $curriculumRequest->student->name }} &middot;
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
        <p class="empty">No students have submitted a curriculum request yet.</p>
    @endforelse
    @if ($requests->hasPages())
        {{ $requests->links('pagination::simple-bootstrap-5') }}
    @endif
@endsection
