@extends($user->isAdmin() ? 'layouts.admin' : 'layouts.workspace')

@section('title', 'Earnings')

@push('styles')
    <link rel="stylesheet" href="{{ asset('marketplace.css') }}">
@endpush

@section('content')
    @php
        $money = fn ($paise) => ($paise < 0 ? '−' : '').'₹'.number_format(abs($paise) / 100, 2);
        $teacherNet = $totals->teacher - $totals->gateway - $totals->gst - $totals->other;
    @endphp

    <h1>Earnings</h1>
    <p><a href="{{ route($user->isAdmin() ? 'admin.payouts.index' : 'teacher.payouts.index') }}">{{ $user->isAdmin() ? 'Monthly payouts' : 'Payout details and statements' }}</a></p>
    <section class="market-card" aria-labelledby="demo-earnings-heading">
        <h2 id="demo-earnings-heading">Demo subscription estimates</h2>
        <p>Estimates use the recorded prices and fees for active subscriptions to available, approved demos.</p>
        <dl class="earnings-amounts">
            <div><dt>Estimated teacher net</dt><dd>{{ $money($demoTotals->teacher_net) }}</dd></div>
            @if($user->isAdmin())
                <div><dt>Estimated platform share</dt><dd>{{ $money($demoTotals->platform) }}</dd></div>
            @endif
        </dl>
    </section>

    <details class="market-card">
        <summary>Captured marketplace {{ \App\Services\RazorpayMode::live() ? 'live' : 'test' }} totals</summary>
        <p>These totals use reported Razorpay fees when available and the estimates saved with other payments.</p>
        <dl class="earnings-amounts">
            @if($user->isAdmin())
                <div><dt>Gross amount</dt><dd>{{ $money(round($totals->gross * 100)) }}</dd></div>
                <div><dt>Platform share</dt><dd>{{ $money($totals->platform) }}</dd></div>
            @endif
            <div><dt>Teacher share before deductions</dt><dd>{{ $money($totals->teacher) }}</dd></div>
            <div><dt>Gateway fee</dt><dd>{{ $money($totals->gateway) }}</dd></div>
            <div><dt>GST on gateway fee</dt><dd>{{ $money($totals->gst) }}</dd></div>
            <div><dt>Other configured charges</dt><dd>{{ $money($totals->other) }}</dd></div>
            <div><dt>Teacher net after deductions</dt><dd>{{ $money($teacherNet) }}</dd></div>
        </dl>
    </details>

    @if($user->isAdmin())
        <details class="market-card" @if($errors->any()) open @endif>
            <summary>Fee settings</summary>
            <p>These rates apply to new estimates. When Razorpay reports its fee and GST, the ledger uses those figures.</p>
            <form class="market-form" method="POST" action="{{ route('admin.earnings.fees') }}">
                @csrf
                @method('PATCH')
                <label>Gateway fee rate (%)
                    <input type="number" name="gateway_percent" step=".01" min="0" max="100" required value="{{ old('gateway_percent', $settings->gateway_fee_bps / 100) }}">
                </label>
                <label>GST on the gateway fee (%)
                    <input type="number" name="gst_percent" step=".01" min="0" max="100" required value="{{ old('gst_percent', $settings->gateway_gst_bps / 100) }}">
                </label>
                <label>Other charge per payment (₹, including any tax)
                    <input type="number" name="other_fee" step=".01" min="0" max="100000" required value="{{ old('other_fee', $settings->other_fee_paise / 100) }}">
                </label>
                <button type="submit">Save fee estimates</button>
            </form>
        </details>
    @endif

    <details class="market-card" @if(request()->has('amount')) open @endif>
        <summary>Estimate a teaching payment</summary>
        <p>Seekhoza deducts a 10% platform fee from the teaching fee. Gateway fees, GST on those fees, and other configured charges also come out of teacher earnings.</p>
        <p>The GST estimate covers the gateway fee only.</p>
        <form class="market-form" method="GET" action="{{ route($user->role.'.earnings.index') }}">
            <label>Monthly teaching amount per student (₹)
                <input type="number" name="amount" step=".01" min="0" max="100000" required value="{{ $previewAmount }}">
            </label>
            <button type="submit">Calculate estimate</button>
        </form>
        <dl class="earnings-amounts">
            <div><dt>Teacher’s platform fee (10%)</dt><dd>{{ $money($preview['platform']) }}</dd></div>
            @if($user->isAdmin())
                <div><dt>Student’s platform fee (10%)</dt><dd>{{ $money($preview['platform']) }}</dd></div>
                <div><dt>Total Seekhoza fee</dt><dd>{{ $money(2 * $preview['platform']) }}</dd></div>
                <div><dt>Student pays</dt><dd>{{ $money($preview['gross']) }}</dd></div>
            @endif
            <div><dt>Teacher share before gateway charges</dt><dd>{{ $money($preview['teacher']) }}</dd></div>
            <div><dt>Gateway fee estimate ({{ $settings->gateway_fee_bps / 100 }}%)</dt><dd>{{ $money($preview['gateway_fee_paise']) }}</dd></div>
            <div><dt>GST on gateway fee ({{ $settings->gateway_gst_bps / 100 }}%)</dt><dd>{{ $money($preview['gateway_gst_paise']) }}</dd></div>
            <div><dt>Other configured charges</dt><dd>{{ $money($preview['other_fee_paise']) }}</dd></div>
            <div><dt>Estimated teacher net</dt><dd>{{ $money($preview['net']) }}</dd></div>
        </dl>
    </details>

    <details class="market-card" @if(request()->has('page')) open @endif>
        <summary>{{ \App\Services\RazorpayMode::live() ? 'Live' : 'Test' }} earnings ledger</summary>
        @if($payments->isEmpty())
            <p>No captured marketplace {{ \App\Services\RazorpayMode::live() ? 'live' : 'test' }} payments yet.</p>
        @else
            <div class="market-table" role="region" aria-label="{{ \App\Services\RazorpayMode::live() ? 'Live' : 'Test' }} earnings ledger" tabindex="0">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Course and batch</th>
                            @if($user->isAdmin())
                                <th scope="col">Teacher</th>
                                <th scope="col">Gross</th>
                                <th scope="col">Platform</th>
                            @endif
                            <th scope="col">Teacher share</th>
                            <th scope="col">Gateway fee</th>
                            <th scope="col">Fee GST</th>
                            <th scope="col">Other charges</th>
                            <th scope="col">Teacher net</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $payment)
                            <tr>
                                <td>{{ $payment->course_title }} · {{ $payment->batch_name }}<br><small>Payment #{{ $payment->id }}</small></td>
                                @if($user->isAdmin())
                                    <td>{{ $payment->teacher_name }}</td>
                                    <td>{{ $money(round($payment->amount * 100)) }}</td>
                                    <td>{{ $money($payment->commission_paise ?? 0) }}</td>
                                @endif
                                <td>{{ $money($payment->teacher_paise ?? 0) }}</td>
                                <td>{{ $money($payment->gateway_fee_paise ?? 0) }}<br><small>{{ $payment->gateway_fee_source === 'razorpay' ? 'Razorpay reported' : 'Estimate' }}</small></td>
                                <td>{{ $money($payment->gateway_gst_paise ?? 0) }}</td>
                                <td>{{ $money($payment->other_fee_paise ?? 0) }}</td>
                                <td>{{ $money($payment->teacherNetPaise()) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $payments->links('pagination::simple-bootstrap-5') }}
        @endif
    </details>
@endsection
