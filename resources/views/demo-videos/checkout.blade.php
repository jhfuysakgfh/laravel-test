@extends('layouts.workspace')

@section('title', 'Demo subscription')

@section('content')
    <a href="{{ route('student.demo-videos.index') }}">Back to demo videos</a>
    <div class="demo-checkout-grid">
        <section class="workspace-card demo-checkout-video" aria-labelledby="video-{{ $video->id }}">
            <h1 id="video-{{ $video->id }}">{{ $video->title }}</h1>
            @include('demo-videos.player')
            @include('demo-videos.syllabus')
        </section>

        <section class="workspace-card" aria-labelledby="demo-checkout-heading">
            <h2 id="demo-checkout-heading">{{ $isSubscribed ? 'Your subscription is active' : 'Subscription summary' }}</h2>
            <dl class="demo-checkout-details">
                <dt>Teacher</dt>
                <dd>{{ $video->uploader?->name ?? config('app.name') }} @include('student.class-start', ['instructor' => $video->uploader])</dd>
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
            </dl>
            @if($listedPrice !== null)
                <div class="demo-checkout-total">
                    <span>{{ $canCheckout ? 'Monthly total' : 'Monthly fee' }}</span>
                    <strong>₹{{ number_format($listedPrice / 100, 2) }}</strong>
                </div>
            @endif
            @if($isSubscribed && $subscription->charged_paise > 0)
                <p>Amount paid ₹{{ number_format($subscription->charged_paise / 100, 2) }}</p>
            @endif
            @if(!$isSubscribed && $video->uploader?->class_start_date?->toDateString() > today('Asia/Kolkata')->toDateString())
                <p>Your paid month starts on {{ $video->uploader->class_start_date->format('j F Y') }} (IST), when teaching begins.</p>
            @endif
            @if($subscription?->expires_at)
                <p>{{ $isSubscribed ? 'Access ends' : 'Access ended' }} {{ $subscription->expires_at->timezone('Asia/Kolkata')->format('d M Y, g:i A') }} IST.</p>
            @endif
            <div class="demo-checkout-actions">
                @if($isSubscribed)
                    @include('demo-videos.class-chat-links', ['checkout' => true])
                    @if($video->classSubject)
                        <a href="{{ route('student.live-classes.index') }}">View live classes</a>
                    @endif
                    <a href="{{ route('student.demo-videos.index', ['filter' => 'subscribed']) }}">My subscriptions</a>
                @endif
            </div>

            @if($canCheckout)
                <section class="demo-payment-checkout" aria-labelledby="razorpay-checkout-heading">
                    <h3 id="razorpay-checkout-heading">{{ $subscription ? ($isSubscribed ? 'Renew subscription' : 'Reactivate subscription') : 'Payment' }}</h3>
                    @if($isSubscribed)
                        <p>Pay now to keep your remaining days. After payment, your access will extend to
                            <strong>{{ \App\Services\SubscriptionPeriod::end($subscription->expires_at)->timezone('Asia/Kolkata')->format('d M Y, g:i A') }} IST</strong>.
                        </p>
                    @endif
                    @if($checkoutAvailable)
                        <form id="demo-razorpay-checkout-form" method="POST" action="{{ route('student.demo-videos.test-order', $video) }}"
                              data-verify-url="{{ route('student.demo-videos.test-verify', $video) }}"
                              data-script-url="https://checkout.razorpay.com/v1/checkout.js">
                            @csrf
                            <p id="razorpay-payment-mode" class="field-help">{{ \App\Services\RazorpayMode::live() ? 'Live payment. You will be charged the amount shown for one month.' : 'Checkout preview. No money will be charged.' }}</p>
                            <button type="submit" class="workspace-button" aria-describedby="razorpay-payment-mode">Pay ₹{{ number_format($listedPrice / 100, 2) }} with Razorpay</button>
                            <p id="demo-razorpay-status" class="field-help" role="status" hidden></p>
                        </form>
                        <noscript><p>Enable JavaScript to open Razorpay Checkout.</p></noscript>
                        @push('scripts')
                            <script src="{{ asset('demo-razorpay-checkout.js') }}" defer></script>
                        @endpush
                    @else
                        <button type="button" class="workspace-button" aria-describedby="razorpay-unavailable" disabled>Pay with Razorpay</button>
                        <p id="razorpay-unavailable" class="field-help">{{ $hasPayablePrice
                            ? 'Razorpay Checkout is currently unavailable.'
                            : 'Razorpay Checkout needs a listed price of at least ₹1.00.' }}</p>
                    @endif
                </section>
            @endif
        </section>
    </div>
@endsection
