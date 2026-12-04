@extends('layouts.workspace')
@section('title', 'Secure checkout')

@section('content')
    <section class="workspace-card">
        <h1>{{ $course->title }}</h1>
        <p>Razorpay Test Mode · ₹{{ number_format($amount / 100, 2) }} simulated monthly fee</p>
        <button type="button" id="pay" class="desk-button">Start test payment</button>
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
