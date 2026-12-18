@extends('layouts.workspace')

@section('title', 'Student curriculum requests')

@section('content')
    <header class="desk-heading">
        <h1>Student curriculum requests</h1>
        <a href="{{ route('teacher.syllabi.index') }}">View student syllabus requests</a>
    </header>
    @forelse ($requests as $item)
        <article class="workspace-card">
            <div class="section-heading">
                <h2>{{ $item->chapter }}</h2>
                <span>{{ \App\Models\StudentCurriculumRequest::STATUSES[$item->status] }}</span>
            </div>
            <p>{{ $item->curriculum }} &middot; {{ $item->subject }} &middot; {{ $item->student?->role === 'admin' ? 'Requested by admin' : ($item->student?->name ?? 'Student') }} &middot; {{ $item->created_at->timezone('Asia/Kolkata')->format('d M Y') }}</p>
            @if(filled($item->details))
                <p class="curriculum-request-details">{{ $item->details }}</p>
            @endif
            @if($item->status !== 'fulfilled')
                <a class="desk-button" href="{{ route('teacher.demo-videos.index', ['curriculum_request_id' => $item->id]) }}#upload-video-heading">Upload demo for this request</a>
            @endif
        </article>
    @empty
        <p class="empty">No demo topic requests yet.</p>
    @endforelse
    {{ $requests->links('pagination::simple-bootstrap-5') }}
@endsection
