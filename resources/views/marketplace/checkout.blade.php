@extends('layouts.workspace')
@section('title', 'Secure checkout')

@section('content')
    <section class="workspace-card">
        <h1>{{ $course->title }}</h1>
        <dl class="demo-checkout-details">
            <dt>Teaching fee</dt><dd>₹{{ number_format($teacherFee / 100, 2) }}</dd>
            <dt>Platform fee (10%)</dt><dd>₹{{ number_format($platformFee / 100, 2) }}</dd>
        </dl>
        <div class="demo-checkout-total">
            <span>Monthly total</span>
            <strong>₹{{ number_format($amount / 100, 2) }}</strong>
        </div>
        <p id="marketplace-payment-mode" class="field-help">Checkout preview. No money will be charged.</p>
        <button type="button" id="pay" class="desk-button" aria-describedby="marketplace-payment-mode">Continue to Razorpay</button>
        <p>Once Razorpay confirms payment, your subscription will appear under Courses.</p>
        <a href="{{ route('student.marketplace.index') }}">Return to courses</a>
    </section>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        document.getElementById('pay').addEventListener('click', () => {
            if (!window.Razorpay) {
                alert('Checkout could not load. Please reload this page.');
                return;
            }

            const checkout = new Razorpay({
                key: @js(config('services.razorpay.key')),
                order_id: @js($orderId),
                amount: @js($amount),
                currency: 'INR',
                name: @js(config('app.name')),
                description: @js($course->title),
                theme: { color: '#8f4e2e' },
                handler: () => window.location.assign(@js(route('student.marketplace.index'))),
            });
            checkout.open();
        });
    </script>
@endsection
