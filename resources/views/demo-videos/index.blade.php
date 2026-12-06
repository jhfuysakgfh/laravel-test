@extends('layouts.workspace')

@section('title', 'Demo videos')

@section('content')
    <h1>Demo videos</h1>
    @include('demo-videos.review-notices')
    @include('demo-videos.upload')

    <section class="workspace-card demo-video-library" aria-labelledby="video-library-heading">
        <h2 id="video-library-heading">My demo videos</h2>
        <nav class="class-picker demo-review-filters" aria-label="Filter demo videos by review status">
            <a href="{{ route('teacher.demo-videos.index') }}#video-library-heading" @if($reviewStatus === null) aria-current="true" @endif>All videos</a>
            @foreach(\Illuminate\Support\Arr::except(\App\Models\DemoVideo::REVIEW_LABELS, [\App\Models\DemoVideo::REJECTED]) as $status => $label)
                <a href="{{ route('teacher.demo-videos.index', ['review_status' => $status]) }}#video-library-heading" @if($reviewStatus === $status) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="demo-video-grid">
            @forelse($videos as $video)
                @include('demo-videos.card')
            @empty
                <p class="empty">{{ $reviewStatus !== null ? 'No demo videos match this review status.' : 'No demo videos to display.' }}</p>
            @endforelse
        </div>
        @if($videos->hasPages())
            {{ $videos->links('pagination::simple-bootstrap-5') }}
        @endif
    </section>
@endsection
