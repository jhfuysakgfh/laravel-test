@extends('layouts.admin')

@section('title', 'Demo videos')

@section('content')
    <h1>Demo videos</h1>
    <p class="intro">@if(config('demo-videos.ai_review'))AI checks new uploads. You can approve or reject pending videos manually before the check finishes.@else Review each upload manually before publication. @endif</p>
    <nav class="class-picker" aria-label="Review queue">
        <a href="{{ route('admin.demo-videos.index') }}" @if(!$overdue && !$cleanup) aria-current="page" @endif>Available videos</a>
        <a href="{{ route('admin.demo-videos.index', ['overdue' => 1]) }}" @if($overdue) aria-current="page" @endif>Overdue reviews ({{ $overdueCount }})</a>
        <a href="{{ route('admin.demo-videos.index', ['cleanup' => 1]) }}" @if($cleanup) aria-current="page" @endif>Rejected or missing</a>
    </nav>
    <p class="intro">{{ number_format($videos->total()) }} {{ $cleanup ? 'rejected or missing' : 'available' }} {{ Str::plural('video', $videos->total()) }} across all teachers.</p>

    <div class="demo-video-grid admin-video-grid">
        @forelse($videos as $video)
            @include('demo-videos.card')
        @empty
            <p class="empty">{{ $overdue ? 'No overdue reviews for available demo videos.' : ($cleanup ? 'No rejected or missing demos.' : 'No demo videos are available.') }}</p>
        @endforelse
    </div>
    @if($videos->hasPages())
        {{ $videos->links('pagination::simple-bootstrap-5') }}
    @endif
@endsection
