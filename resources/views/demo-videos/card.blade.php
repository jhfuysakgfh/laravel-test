<article>
    <h3 id="video-{{ $video->id }}">{{ $video->title }}</h3>
    @if($video->classSubject || $video->topic)
        <p class="field-help">{{ implode(' · ', array_filter([
            $video->classSubject?->academicClass?->name,
            $video->classSubject?->subject?->name,
            $video->topic,
        ], fn ($value) => $value !== null)) }}</p>
    @endif
    @if($user->role === 'student')
        <p class="field-help">{{ $video->uploader?->name ?? 'Learning Portal' }}</p>
    @else
        @if($user->isAdmin())
            <p class="field-help">{{ $video->uploader?->name ?? 'Former teacher' }} · {{ $video->subscriptions_count }} {{ Str::plural('subscriber', $video->subscriptions_count) }}</p>
        @endif
        <p class="demo-status" data-status="{{ $video->review_status }}">{{ \App\Models\DemoVideo::REVIEW_LABELS[$video->review_status] ?? 'Pending review' }}</p>
        @if($video->review_message)
            <p>{{ $video->review_message }}</p>
        @endif
    @endif
    <video controls playsinline preload="metadata" aria-labelledby="video-{{ $video->id }}">
        <source src="{{ route($user->role.'.demo-videos.play', $video) }}" type="video/mp4">
        Your browser does not support this video player.
    </video>
    @if($user->role === 'student')
        <div class="demo-video-subscribe">
            @if($video->is_subscribed)
                <span>Subscribed</span>
            @else
                <form method="POST" action="{{ route('student.demo-videos.subscribe', $video) }}">
                    @csrf
                    <button class="workspace-button" type="submit" aria-label="Subscribe for free to {{ $video->title }}">Subscribe for free</button>
                </form>
            @endif
        </div>
    @endif
</article>
