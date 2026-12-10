<div class="demo-video-subscribe">
    @if($video->is_subscribed)
        <span>Subscribed · Free access active</span>
        @include('demo-videos.class-chat-links')
    @else
        <a class="workspace-button demo-subscribe-link" href="{{ route('student.demo-videos.checkout', $video) }}"
           aria-label="Subscribe to {{ $video->title }}">Subscribe</a>
    @endif
</div>
