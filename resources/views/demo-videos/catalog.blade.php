@extends('layouts.workspace')

@section('title', 'Demo videos')

@push('styles')
    <link rel="stylesheet" href="{{ asset('demo-catalog.css') }}">
@endpush

@section('content')
    <div class="student-demo-catalog">
        <header class="demo-catalog-header">
            <div>
                <h1>Demo videos</h1>
                <p>Explore classes and watch a lesson before joining for free.</p>
            </div>
            <nav class="demo-catalog-tabs" aria-label="Demo video collections">
                <a href="{{ route('student.demo-videos.index', \Illuminate\Support\Arr::except($filters, ['filter'])) }}"
                   @if(!$subscribedOnly) aria-current="page" @endif>Browse demos</a>
                <a href="{{ route('student.demo-videos.index', ['filter' => 'subscribed'] + $filters) }}"
                   @if($subscribedOnly) aria-current="page" @endif>My subscriptions</a>
            </nav>
        </header>

        <div class="demo-catalog-toolbar">
            <nav class="demo-catalog-classes" aria-label="Filter by class">
                <a href="{{ route('student.demo-videos.index', \Illuminate\Support\Arr::except($filters, ['class_id'])) }}"
                   @if($classId === null) aria-current="true" @endif>All classes</a>
                @foreach($catalogClasses as $catalogClass)
                    <a href="{{ route('student.demo-videos.index', ['class_id' => $catalogClass->id] + $filters) }}"
                       @if($classId === (int) $catalogClass->id) aria-current="true" @endif>
                        {{ $catalogClass->name }}@if($catalogClass->board) &middot; {{ $catalogClass->board->name }}@endif
                    </a>
                @endforeach
            </nav>

            <form class="demo-catalog-search" action="{{ route('student.demo-videos.index') }}" method="GET" role="search">
                @if($subscribedOnly)<input type="hidden" name="filter" value="subscribed">@endif
                @if($classId !== null)<input type="hidden" name="class_id" value="{{ $classId }}">@endif
                <input type="search" name="q" aria-label="Search demos" placeholder="Search by topic, subject, or teacher"
                       value="{{ $search }}" maxlength="100">
                <button class="workspace-button" type="submit">Search</button>
            </form>
        </div>

        <section aria-label="Demo video results">
            <div class="demo-catalog-results">
                <p>{{ $videos->total() }} {{ Str::plural('demo', $videos->total()) }}{{ $search !== '' ? ' matching “'.$search.'”' : '' }}</p>
                @if($search !== '' || $classId !== null)
                    <a href="{{ route('student.demo-videos.index', $subscribedOnly ? ['filter' => 'subscribed'] : []) }}">Clear filters</a>
                @endif
            </div>
            <div class="demo-catalog-grid">
                @forelse($videos as $video)
                    @include('demo-videos.catalog-card')
                @empty
                    <p class="workspace-card demo-catalog-empty">
                        {{ $classId !== null || $search !== '' ? 'No demos match your filters.'
                            : ($subscribedOnly ? 'Your demo subscriptions will appear here.' : 'Approved demos will appear here.') }}
                    </p>
                @endforelse
            </div>
            @if($videos->hasPages())
                {{ $videos->links('pagination::simple-bootstrap-5') }}
            @endif
        </section>
    </div>
@endsection
