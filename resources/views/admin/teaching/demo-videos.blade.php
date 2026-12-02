@extends('layouts.admin')

@section('title', 'Demo videos')

@section('content')
    <h1>Demo videos</h1>
    <p class="intro">{{ number_format($videos->total()) }} {{ Str::plural('upload', $videos->total()) }} across all teachers.</p>

    <div class="demo-video-grid admin-video-grid">
        @forelse($videos as $video)
            @include('demo-videos.card')
        @empty
            <p class="empty">No demo videos have been uploaded yet.</p>
        @endforelse
    </div>
    @if($videos->hasPages())
        {{ $videos->links('pagination::simple-bootstrap-5') }}
    @endif
@endsection
