@extends('layouts.workspace')

@section('title', 'Payout details')

@section('content')
    <header class="desk-heading">
        <div>
            <a href="{{ route('teacher.earnings.index') }}">Back to earnings</a>
            <h1>Payout details</h1>
        </div>
    </header>

    <section class="workspace-card" aria-labelledby="payout-account">
        <h2 id="payout-account">Bank account</h2>
        @if($account)
            <p>Account ending in {{ $account->last_four }} · {{ match($account->status) {
                'verified' => 'Verified', 'needs_correction' => 'Needs correction', default => 'Pending verification',
            } }}</p>
            @if($account->review_note)
                <p>{{ $account->review_note }}</p>
            @endif
        @endif
        <details @if(!$account || $errors->any()) open @endif>
            <summary>{{ $account ? 'Replace payout account' : 'Add payout account' }}</summary>
            <p>Seekhoza verifies new account details before they can be used for a payout.</p>
            <form class="note-form" method="POST" action="{{ route('teacher.payout-accounts.save') }}">
                @csrf
                @method('PUT')
                <label for="account-holder">Account holder name</label>
                <input id="account-holder" name="account_holder" maxlength="120" autocomplete="off" required>
                <label for="account-number">Bank account number</label>
                <input id="account-number" name="account_number" type="password" inputmode="numeric" maxlength="34" autocomplete="off" required>
                <label for="confirm-account-number">Confirm bank account number</label>
                <input id="confirm-account-number" name="account_number_confirmation" type="password" inputmode="numeric" maxlength="34" autocomplete="off" required>
                <label for="account-ifsc">IFSC</label>
                <input id="account-ifsc" name="ifsc" maxlength="11" autocomplete="off" required>
                <label for="payout-password">Your Seekhoza password</label>
                <input id="payout-password" type="password" name="current_password" autocomplete="current-password" required>
                <button class="workspace-button" type="submit">Submit for verification</button>
            </form>
        </details>
    </section>

    <section class="workspace-card" aria-labelledby="payout-history">
        <h2 id="payout-history">Monthly payout statements</h2>
        @forelse($payouts as $payout)
            <article class="note">
                <div>
                    <strong>{{ \Illuminate\Support\Carbon::parse($payout->period)->format('F Y') }}</strong>
                    @include('payouts.statement-details')
                </div>
            </article>
        @empty
            <p>No approved payout statements yet.</p>
        @endforelse
        {{ $payouts->links('pagination::simple-bootstrap-5') }}
    </section>
@endsection
