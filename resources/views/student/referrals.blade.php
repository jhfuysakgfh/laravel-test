@extends('layouts.workspace')

@section('title', 'Refer & earn')

@section('content')
    <header class="desk-heading">
        <div><h1>Refer &amp; earn</h1><p>Invite students to join {{ config('app.name') }} and earn rewards when they subscribe.</p></div>
    </header>
    <section class="workspace-card">
        <h2>Your invite link</h2>
        <p><strong>{{ $user->referral_code }}</strong></p>
        <label for="referral-link">Share this link</label>
        <input id="referral-link" class="workspace-input" value="{{ $referralLink }}" readonly onclick="this.select()">
        <p class="field-help">Withdrawals open when your balance reaches 5,000 points (₹500).</p>
    </section>
    <section class="workspace-card" aria-labelledby="referral-balance">
        <h2 id="referral-balance">Available balance</h2>
        <p><strong>{{ number_format($points) }} points</strong> · ₹{{ number_format($points / 10, 2) }}</p>
        @if($points >= 5000)
            <form method="POST" action="{{ route('student.referrals.withdraw') }}">
                @csrf
                <label for="payout-details">UPI ID or bank payout details</label>
                <textarea id="payout-details" name="payout_details" required minlength="5" maxlength="1000">{{ old('payout_details') }}</textarea>
                <button class="workspace-button" type="submit">Request ₹{{ number_format($points / 10, 2) }} withdrawal</button>
                <p class="field-help">A withdrawal request uses your full available points balance.</p>
            </form>
        @else
            <p class="field-help">Earn {{ number_format(max(0, 5000 - $points)) }} more points to request a withdrawal.</p>
        @endif
    </section>
    <section class="workspace-card">
        <h2>Your referrals</h2>
        @forelse($referrals as $referral)
            <article class="note"><div><strong>{{ $referral->name }}</strong><small>{{ ucfirst($referral->status) }} @if($referral->qualified_at) · Reward credited {{ \Illuminate\Support\Carbon::parse($referral->qualified_at)->format('d M Y') }} @endif</small></div></article>
        @empty
            <p class="empty">No one has joined with your link yet.</p>
        @endforelse
    </section>
    @if($withdrawals->isNotEmpty())
        <section class="workspace-card"><h2>Withdrawal requests</h2>
            @foreach($withdrawals as $withdrawal)
                <article class="note"><div><strong>₹{{ number_format($withdrawal->amount_paise / 100, 2) }}</strong><small>{{ ucfirst($withdrawal->status) }} · {{ \Illuminate\Support\Carbon::parse($withdrawal->created_at)->format('d M Y') }}</small></div></article>
            @endforeach
        </section>
    @endif
    <section class="workspace-card"><h2>Points history</h2>
        @forelse($transactions as $transaction)
            <article class="note"><div><strong>{{ $transaction->points > 0 ? '+' : '' }}{{ $transaction->points }} points</strong><small>{{ $transaction->description }} · {{ \Illuminate\Support\Carbon::parse($transaction->created_at)->format('d M Y') }}</small></div></article>
        @empty
            <p class="empty">Your earned points will appear here.</p>
        @endforelse
    </section>
@endsection
