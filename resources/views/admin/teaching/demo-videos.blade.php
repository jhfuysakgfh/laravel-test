@extends('layouts.admin')

@section('title', 'Demo videos')

@section('content')
    <h1>Demo videos</h1>
    <nav class="class-picker" aria-label="Review queue">
        <a href="{{ route('admin.demo-videos.index') }}" @if(!$overdue) aria-current="page" @endif>All videos</a>
        <a href="{{ route('admin.demo-videos.index', ['overdue' => 1]) }}" @if($overdue) aria-current="page" @endif>Overdue reviews ({{ $overdueCount }})</a>
    </nav>
    <p class="intro">{{ number_format($videos->total()) }} available {{ Str::plural('video', $videos->total()) }} across all teachers.</p>

    <div class="demo-video-grid admin-video-grid">
        @forelse($videos as $video)
            @include('demo-videos.card')
        @empty
            <p class="empty">{{ $overdue ? 'No overdue reviews for available demo videos.' : 'No demo videos are available.' }}</p>
        @endforelse
    </div>
    @if($videos->hasPages())
        {{ $videos->links('pagination::simple-bootstrap-5') }}
    @endif
@endsection
