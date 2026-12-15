<div class="demo-video-subscribe">
    @if($video->is_subscribed)
        @if($video->renewal_due)
            <span>Expires within 7 days</span>
            <a class="workspace-button demo-subscribe-link" href="{{ route('student.demo-videos.checkout', $video) }}#razorpay-checkout-heading"
               aria-label="Renew {{ $video->title }} and pay">Renew and pay</a>
        @else
            <span>Subscription active</span>
        @endif
        @include('demo-videos.class-chat-links')
    @else
        <a class="workspace-button demo-subscribe-link" href="{{ route('student.demo-videos.checkout', $video) }}"
           aria-label="Subscribe to {{ $video->title }}">Subscribe</a>
    @endif
</div>
