<div class="demo-video-subscribe">
    @if($video->is_subscribed)
        <span>Subscribed · Free access active</span>
        @if($video->classSubject)
            <a href="{{ route('student.class-chats.show', [$video->user_id, $video->classSubject->class_id]) }}">Open class chat</a>
        @endif
    @else
        <a class="workspace-button demo-subscribe-link" href="{{ route('student.demo-videos.checkout', $video) }}"
           aria-label="Subscribe to {{ $video->title }}">Subscribe</a>
    @endif
</div>
