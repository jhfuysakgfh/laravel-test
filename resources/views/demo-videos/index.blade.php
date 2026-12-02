@extends('layouts.workspace')

@section('title', 'Demo videos')

@section('content')
    <h1>Demo videos</h1>

    @if($user->role === 'teacher')
        @include('demo-videos.upload')
    @else
        <nav class="class-picker" aria-label="Demo video filters">
            <a href="{{ route('student.demo-videos.index') }}" @if(!$subscribedOnly) aria-current="true" @endif>All videos</a>
            <a href="{{ route('student.demo-videos.index', ['filter' => 'subscribed']) }}" @if($subscribedOnly) aria-current="true" @endif>My subscriptions</a>
        </nav>
    @endif

    <section class="workspace-card demo-video-library" aria-labelledby="video-library-heading">
        <h2 id="video-library-heading">{{ $user->role === 'teacher' ? 'My demo videos' : ($subscribedOnly ? 'My subscriptions' : 'Watch demo videos') }}</h2>
        @if($user->role === 'teacher')
            <nav class="class-picker demo-review-filters" aria-label="Filter demo videos by review status">
                <a href="{{ route('teacher.demo-videos.index') }}#video-library-heading" @if($reviewStatus === null) aria-current="true" @endif>All videos</a>
                @foreach(\App\Models\DemoVideo::REVIEW_LABELS as $status => $label)
                    <a href="{{ route('teacher.demo-videos.index', ['review_status' => $status]) }}#video-library-heading" @if($reviewStatus === $status) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        @endif
        <div class="demo-video-grid">
            @forelse($videos as $video)
                @include('demo-videos.card')
            @empty
                @if($reviewStatus !== null)
                    <p class="empty">No demo videos match this review status.</p>
                @else
                    <p class="empty">{{ $user->role === 'teacher' ? 'No demo videos uploaded yet.' : ($subscribedOnly ? 'You have no demo video subscriptions to display.' : 'Approved demo videos will appear here when they’re available.') }}</p>
                @endif
            @endforelse
        </div>
        @if($videos->hasPages())
            {{ $videos->links('pagination::simple-bootstrap-5') }}
        @endif
    </section>
@endsection
