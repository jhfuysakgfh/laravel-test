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
        <input id="referral-link" class="workspace-input" value="{{ $referralLink }}" readonly>
        <div class="note-actions">
            <button class="workspace-button" type="button" id="copy-referral-link">Copy link</button>
            <button class="workspace-button" type="button" id="open-referral-share">Share invite</button>
        </div>
        <p id="referral-share-status" class="field-help" role="status" aria-live="polite"></p>
        <p class="field-help">Withdrawals open when your balance reaches 5,000 points (₹500).</p>
    </section>
    <section class="workspace-card" aria-labelledby="referral-balance">
        <h2 id="referral-balance">Available balance</h2>
        <p><strong>{{ number_format($points) }} points</strong> · ₹{{ number_format($points / 10, 2) }}</p>
        @if($points >= 5000)
            <form method="POST" action="{{ route($user->role.'.referrals.withdraw') }}">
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
    <dialog id="referral-share-dialog" aria-labelledby="referral-share-title" style="width:min(92vw,34rem);padding:1.25rem;border:0;border-radius:1rem;box-shadow:0 1rem 3rem #0004">
        <h2 id="referral-share-title">Share with friends</h2>
        <p>Choose where to send your personal invite.</p>
        <div class="note-actions">
            <a class="workspace-button" id="referral-whatsapp" target="_blank" rel="noopener noreferrer">WhatsApp</a>
            <a class="workspace-button" id="referral-telegram" target="_blank" rel="noopener noreferrer">Telegram</a>
            <a class="workspace-button" id="referral-facebook" target="_blank" rel="noopener noreferrer">Facebook</a>
            <a class="workspace-button" id="referral-x" target="_blank" rel="noopener noreferrer">X</a>
            <a class="workspace-button" id="referral-linkedin" target="_blank" rel="noopener noreferrer">LinkedIn</a>
            <a class="workspace-button" id="referral-reddit" target="_blank" rel="noopener noreferrer">Reddit</a>
            <a class="workspace-button" id="referral-email">Email</a>
            <a class="workspace-button" id="referral-sms">Messages</a>
            <button class="workspace-button" type="button" id="referral-native-share">More apps</button>
        </div>
        <form method="dialog" style="margin-top:1rem"><button class="workspace-button" type="submit">Close</button></form>
    </dialog>
    @push('scripts')
        <script>
            (() => {
                const url = @json($referralLink);
                const message = `Join {{ config('app.name') }} for online classes, demo lessons and study materials. Get started: ${url}`;
                const text = encodeURIComponent(`Join {{ config('app.name') }} for online classes, demo lessons and study materials.`);
                const encodedUrl = encodeURIComponent(url);
                const dialog = document.getElementById('referral-share-dialog');
                const status = document.getElementById('referral-share-status');
                document.getElementById('referral-whatsapp').href = `https://wa.me/?text=${encodeURIComponent(message)}`;
                document.getElementById('referral-telegram').href = `https://t.me/share/url?url=${encodedUrl}&text=${text}`;
                document.getElementById('referral-facebook').href = `https://www.facebook.com/sharer/sharer.php?u=${encodedUrl}&quote=${text}`;
                document.getElementById('referral-x').href = `https://twitter.com/intent/tweet?text=${text}&url=${encodedUrl}`;
                document.getElementById('referral-linkedin').href = `https://www.linkedin.com/sharing/share-offsite/?url=${encodedUrl}`;
                document.getElementById('referral-reddit').href = `https://www.reddit.com/submit?url=${encodedUrl}&title=${text}`;
                document.getElementById('referral-email').href = `mailto:?subject=${encodeURIComponent('Learning invite')}&body=${encodeURIComponent(message)}`;
                document.getElementById('referral-sms').href = `sms:?&body=${encodeURIComponent(message)}`;
                document.getElementById('open-referral-share').addEventListener('click', () => dialog.showModal());
                document.getElementById('copy-referral-link').addEventListener('click', async () => {
                    try { await navigator.clipboard.writeText(url); status.textContent = 'Your personal referral link has been copied.'; }
                    catch (error) { const input = document.getElementById('referral-link'); input.focus(); input.select(); status.textContent = 'Select and copy your personal referral link.'; }
                });
                document.getElementById('referral-native-share').addEventListener('click', async () => {
                    if (!navigator.share) { status.textContent = 'Choose a listed app to share your invite.'; return; }
                    try { await navigator.share({ title: 'Learning invite', text: message, url }); dialog.close(); }
                    catch (error) { if (error.name !== 'AbortError') status.textContent = 'Sharing is unavailable right now.'; }
                });
            })();
        </script>
    @endpush
@endsection
