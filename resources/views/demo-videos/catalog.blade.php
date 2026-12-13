@extends('layouts.workspace')

@section('title', 'Demo videos')

@push('styles')
    <link rel="stylesheet" href="{{ asset('demo-catalog.css') }}?v=2">
@endpush

@section('content')
    <div class="student-demo-catalog">
        <header class="demo-catalog-header">
            <div>
                <span class="demo-grade">{{ $user->preferredClass?->name ?? 'Your class' }}</span>
                <h1>Demo videos</h1>
                <p>{{ $subscribedOnly ? 'Revisit lessons from teachers you subscribe to.' : 'Preview a lesson before you subscribe.' }}</p>
            </div>
            <svg viewBox="0 0 220 116" aria-hidden="true" fill="none">
                <circle cx="114" cy="58" r="56" fill="#ffb06d" opacity=".13"/>
                <rect x="36" y="23" width="132" height="79" rx="12" transform="rotate(-10 36 23)" fill="#b86a49" stroke="#ffa66d"/>
                <rect x="57" y="20" width="133" height="85" rx="12" fill="#321f26" stroke="#ffc590" stroke-width="2"/>
                <circle cx="123" cy="57" r="23" fill="#ffc590"/>
                <path d="M117 46v22l17-11z" fill="#522933"/>
                <path d="M72 91h103" stroke="#805547" stroke-width="4" stroke-linecap="round"/>
                <path d="M72 91h44" stroke="#ed985e" stroke-width="4" stroke-linecap="round"/>
                <circle cx="116" cy="91" r="4" fill="#ffdfaf"/>
                <path d="M24 53l3 8 8 3-8 3-3 8-3-8-8-3 8-3zM202 7l3 9 9 3-9 3-3 9-3-9-9-3 9-3z" fill="#ffda9e"/>
            </svg>
        </header>

        <div class="demo-catalog-toolbar">
            <nav class="demo-catalog-tabs" aria-label="Demo video collections">
                <a href="{{ route('student.demo-videos.index', \Illuminate\Support\Arr::except($filters, ['filter'])) }}"
                   @if(!$subscribedOnly) aria-current="page" @endif>Browse demos</a>
                <a href="{{ route('student.demo-videos.index', ['filter' => 'subscribed'] + $filters) }}"
                   @if($subscribedOnly) aria-current="page" @endif>My subscriptions</a>
            </nav>
            <form class="demo-catalog-search" action="{{ route('student.demo-videos.index') }}" method="GET" role="search">
                @if($subscribedOnly)<input type="hidden" name="filter" value="subscribed">@endif
                @if($classId !== null)<input type="hidden" name="class_id" value="{{ $classId }}">@endif
                <label>
                    <svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
                    <input type="search" name="q" aria-label="Search demos" placeholder="Topic, subject or teacher"
                       value="{{ $search }}" maxlength="100">
                </label>
                <button class="workspace-button" type="submit">Search</button>
            </form>
        </div>

        <section aria-label="Demo video results">
            @if($videos->total() || $search !== '' || $classId !== null)
            <div class="demo-catalog-results">
                <p>{{ $videos->total() }} {{ Str::plural('demo', $videos->total()) }}{{ $search !== '' ? ' matching “'.$search.'”' : '' }}</p>
                @if($search !== '' || $classId !== null)
                    <a href="{{ route('student.demo-videos.index', $subscribedOnly ? ['filter' => 'subscribed'] : []) }}">Clear filters</a>
                @endif
            </div>
            @endif
            <div class="demo-catalog-grid">
                @forelse($videos as $video)
                    @include('demo-videos.catalog-card')
                @empty
                    <div class="demo-catalog-empty">
                        <svg aria-hidden="true" width="32" height="32" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round">
                            <rect x="2" y="5" width="28" height="22" rx="5"/><path d="M13 11v10l8-5z" fill="currentColor"/>
                        </svg>
                        @if($classId !== null || $search !== '')
                            <h2>No demos match your filters.</h2>
                            <p>Try another topic, subject or teacher.</p>
                        @elseif($subscribedOnly)
                            <h2>No subscriptions yet</h2>
                            <p>Your demo subscriptions will appear here.</p>
                            <a href="{{ route('student.demo-videos.index') }}">Browse demos &rarr;</a>
                        @else
                            <h2>No demos yet</h2>
                            <p>Approved demos for {{ $user->preferredClass?->name ?? 'your class' }} will appear here.</p>
                            <a href="{{ route('student.notes.index') }}">Explore study notes &rarr;</a>
                        @endif
                    </div>
                @endforelse
            </div>
            @if($videos->hasPages())
                {{ $videos->links('pagination::simple-bootstrap-5') }}
            @endif
        </section>
    </div>
@endsection
