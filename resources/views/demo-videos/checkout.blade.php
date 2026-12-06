@extends('layouts.workspace')

@section('title', 'Demo subscription')

@section('content')
    <a href="{{ route('student.demo-videos.index') }}">Back to demo videos</a>
    <div class="demo-checkout-grid">
        <section class="workspace-card demo-checkout-video" aria-labelledby="video-{{ $video->id }}">
            <h1 id="video-{{ $video->id }}">{{ $video->title }}</h1>
            @include('demo-videos.player')
        </section>

        <section class="workspace-card" aria-labelledby="demo-checkout-heading">
            <h2 id="demo-checkout-heading">{{ $isSubscribed ? 'Your free access is active' : 'Subscription summary' }}</h2>
            <dl class="demo-checkout-details">
                <dt>Teacher</dt>
                <dd>{{ $video->uploader?->name ?? 'Learning Portal' }}</dd>
                @if($video->classSubject)
                    <dt>Class</dt>
                    <dd>{{ $video->classSubject->academicClass->name }}@if($video->classSubject->academicClass->board) &middot; {{ $video->classSubject->academicClass->board->name }}@endif</dd>
                    <dt>Subject</dt>
                    <dd>{{ $video->classSubject->subject->name }}</dd>
                @endif
                @if($video->topic)
                    <dt>Topic</dt>
                    <dd>{{ $video->topic }}</dd>
                @endif
                <dt>Listed monthly price per student</dt>
                <dd><strong>{{ $listedPrice !== null ? '₹'.number_format($listedPrice / 100, 2) : ($isSubscribed ? 'Unavailable' : 'Not set') }}</strong></dd>
            </dl>
            <div class="demo-checkout-total">
                <span>{{ $isSubscribed ? 'Amount paid' : 'Real charge today' }}</span>
                <strong>₹{{ number_format(($subscription?->charged_paise ?? 0) / 100, 2) }}</strong>
            </div>
            <div class="demo-checkout-actions">
                @if($isSubscribed)
                    @if($video->classSubject)
                        <a class="workspace-button demo-subscribe-link" href="{{ route('student.class-chats.show', [$video->user_id, $video->classSubject->class_id]) }}">Open class chat</a>
                        <a href="{{ route('student.live-classes.index') }}">View live classes</a>
                    @endif
                    <a href="{{ route('student.demo-videos.index', ['filter' => 'subscribed']) }}">My subscriptions</a>
                @endif
            </div>

            @unless($isSubscribed)
                <section class="demo-test-checkout" id="razorpay-test" aria-labelledby="razorpay-test-heading">
                    <h3 id="razorpay-test-heading">Razorpay Test Checkout</h3>
                    @if($checkoutAvailable)
                        <p class="field-help">The sandbox uses the listed price with ₹0 charged in real money. To test UPI, use <code>success@razorpay</code>.</p>
                        <form id="demo-razorpay-test-form" method="POST" action="{{ route('student.demo-videos.test-order', $video) }}"
                              data-verify-url="{{ route('student.demo-videos.test-verify', $video) }}"
                              data-script-url="https://checkout.razorpay.com/v1/checkout.js">
                            @csrf
                            <button type="submit" class="workspace-button">Continue to Razorpay Test Checkout</button>
                            <p id="demo-razorpay-status" class="field-help" role="status" hidden></p>
                        </form>
                        <noscript><p>Enable JavaScript to open Razorpay Checkout.</p></noscript>
                        @push('scripts')
                            <script src="{{ asset('demo-razorpay-checkout.js') }}" defer></script>
                        @endpush
                    @else
                        <p class="field-help">{{ $hasPayablePrice
                            ? 'Razorpay Test Mode keys are required to open hosted checkout.'
                            : 'Razorpay Test Checkout needs a listed price of at least ₹1.00.' }}</p>
                        <form method="POST" action="{{ route('student.demo-videos.subscribe', [$video, 'return_to' => 'checkout']) }}">
                            @csrf
                            <input type="hidden" name="listed_price_paise" value="{{ $listedPrice ?? 'unset' }}">
                            <button type="submit" class="workspace-button">Subscribe for free</button>
                        </form>
                    @endif
                </section>
            @endunless
        </section>
    </div>
@endsection
