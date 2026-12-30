<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Share {{ config('app.name') }} and earn referral rewards. No student account needed.">
    <title>Refer &amp; earn | {{ config('app.name') }}</title>
    <style>
        :root { color-scheme: light; font-family: Inter, ui-sans-serif, system-ui, sans-serif; color: #102d37; background: #f5f8f7; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; }
        .card { width: min(100%, 780px); overflow: hidden; border-radius: 28px; background: white; box-shadow: 0 24px 70px #133b371a; }
        .hero { padding: clamp(30px, 7vw, 62px); color: white; background: radial-gradient(circle at 85% 15%, #ffd779 0 7%, transparent 7.5%), linear-gradient(130deg, #0b5149, #087d69 62%, #19a783); }
        .eyebrow { display: inline-flex; padding: 8px 12px; border: 1px solid #ffffff55; border-radius: 99px; background: #ffffff18; font-size: .82rem; font-weight: 700; letter-spacing: .04em; }
        h1 { max-width: 560px; margin: 22px 0 12px; font-size: clamp(2.4rem, 8vw, 4.6rem); line-height: .98; letter-spacing: -.055em; }
        h1 span { color: #ffe08a; white-space: nowrap; }
        .hero p { max-width: 540px; margin: 0; color: #e1f6ee; font-size: 1.08rem; line-height: 1.6; }
        .content { padding: clamp(24px, 6vw, 42px); }
        h2 { margin: 0 0 12px; }
        .subtle, .foot { color: #62756f; font-size: .92rem; line-height: 1.55; }
        .field { display: grid; gap: 7px; margin: 15px 0; font-weight: 650; }
        input, textarea { width: 100%; min-height: 48px; padding: 12px 14px; border: 1px solid #cbdcd4; border-radius: 10px; color: #102d37; background: white; font: inherit; }
        textarea { min-height: 96px; resize: vertical; }
        input:focus, textarea:focus { outline: 3px solid #a5dec6; border-color: #087d69; }
        .actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 20px; }
        button, .join { min-height: 48px; display: inline-flex; align-items: center; justify-content: center; gap: 9px; padding: 0 19px; border: 0; border-radius: 12px; font: inherit; font-weight: 750; text-decoration: none; cursor: pointer; }
        button { color: #123b32; background: #ffd66f; box-shadow: 0 7px 18px #e9b73433; }
        button.secondary, .join { color: #0c6654; background: #eaf6f0; box-shadow: none; }
        .button-row { display: flex; align-items: center; gap: 10px; }
        .button-row input { min-width: 0; flex: 1; }
        .balance { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin: 22px 0; }
        .metric { padding: 17px; border: 1px solid #d8e8e2; border-radius: 14px; background: #f4faf7; }
        .metric small { display: block; color: #62756f; }
        .metric strong { display: block; margin-top: 5px; font-size: 1.2rem; }
        .list { margin-top: 24px; }
        .item { padding: 13px 0; border-bottom: 1px solid #e6eeea; }
        .item strong, .item small { display: block; }
        .item small { margin-top: 4px; color: #62756f; }
        .notice { padding: 12px 14px; border-radius: 10px; color: #125840; background: #eaf8ef; }
        .errors { color: #a02222; }
        .template { margin: 18px 0 0; padding: 18px 20px; border: 1px solid #d8e8e2; border-radius: 16px; background: #f4faf7; line-height: 1.65; white-space: pre-line; }
        .hint { min-height: 1.5em; margin: 12px 0 0; color: #506a62; font-size: .9rem; }
        dialog { width: min(92vw, 500px); padding: 0; border: 0; border-radius: 22px; color: #102d37; box-shadow: 0 24px 80px #081f2b55; }
        dialog::backdrop { background: #082a28a8; backdrop-filter: blur(4px); }
        .share-panel { padding: 24px; }
        .share-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 18px; }
        .share-head h2 { margin: 0 0 6px; }
        .share-head p { margin: 0; color: #62756f; font-size: .92rem; }
        .close-share { width: 40px; min-height: 40px; padding: 0; color: #38554d; background: #eef5f1; box-shadow: none; font-size: 1.25rem; }
        .share-options { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-top: 22px; }
        .share-option { min-height: 82px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 7px; border: 1px solid #e0ebe6; border-radius: 14px; color: #183a32; background: white; font: inherit; font-size: .86rem; font-weight: 700; text-decoration: none; cursor: pointer; }
        .share-option:hover, .share-option:focus-visible { border-color: #72b39c; background: #f1faf5; }
        .share-icon { width: 34px; height: 34px; display: grid; place-items: center; border-radius: 50%; background: #eaf6f0; font-size: 1.15rem; }
        .share-option.more { width: 100%; margin-top: 10px; min-height: 48px; flex-direction: row; color: white; background: #0b7160; }
        .share-option.more .share-icon { width: 28px; height: 28px; color: #0b5149; background: #d8f4e6; }
        @media (max-width: 520px) { body { padding: 12px; } .share-options { grid-template-columns: repeat(2, minmax(0, 1fr)); } .button-row { align-items: stretch; flex-direction: column; } }
    </style>
</head>
<body>
<main class="card">
    <section class="hero">
        <span class="eyebrow">&#10024; GOOD THINGS ARE BETTER SHARED</span>
        <h1>Learn more.<br>Share more.<br><span>Earn referral rewards.</span></h1>
        <p>Invite friends to {{ config('app.name') }}. Anyone can join the referral program with an email address. No student account needed.</p>
    </section>
    <section class="content">
        @if(session('success'))<p class="notice" role="status">{{ session('success') }}</p>@endif
        @if($errors->any())<div class="errors" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        @if($referrer)
            <h2>Your personal invite link</h2>
            <p class="subtle">Signed in as {{ $referrer->email }}. Share this link so new student signups are credited to you.</p>
            <div class="button-row">
                <input id="referral-link" value="{{ $referralLink }}" readonly aria-label="Your personal referral link">
                <button type="button" class="secondary" id="copy-link">Copy link</button>
            </div>
            <div class="actions"><button type="button" id="share-button">&#8599; Share invite</button></div>
            <div class="template" id="share-message">&#127891; Let&rsquo;s make learning better together!

Join {{ config('app.name') }} for online classes, demo lessons and study materials. I&rsquo;m inviting you to get started.

Sign up here: {{ $referralLink }}</div>
            <p class="hint" id="share-status" role="status" aria-live="polite"></p>

            <div class="balance">
                <div class="metric"><small>Available points</small><strong>{{ number_format($points) }}</strong></div>
                <div class="metric"><small>Estimated balance</small><strong>&#8377;{{ number_format($points / 10, 2) }}</strong></div>
            </div>
            @if($points >= 5000)
                <form method="POST" action="{{ route('refer-earn.withdraw') }}">
                    @csrf
                    <label class="field" for="payout-details">UPI ID or bank payout details<textarea id="payout-details" name="payout_details" required minlength="5" maxlength="1000">{{ old('payout_details') }}</textarea></label>
                    <button type="submit">Request &#8377;{{ number_format($points / 10, 2) }} withdrawal</button>
                    <p class="subtle">A withdrawal request uses your full available points balance.</p>
                </form>
            @else
                <p class="subtle">Earn {{ number_format(max(0, 5000 - $points)) }} more points to request a withdrawal. Withdrawals open at 5,000 points (&#8377;500).</p>
            @endif

            <section class="list"><h2>Your referrals</h2>
                @forelse($referrals as $referral)
                    <div class="item"><strong>{{ $referral->name }}</strong><small>{{ ucfirst($referral->status) }} @if($referral->qualified_at) &middot; Reward credited {{ \Illuminate\Support\Carbon::parse($referral->qualified_at)->format('d M Y') }} @endif</small></div>
                @empty<p class="subtle">No one has joined with your link yet.</p>@endforelse
            </section>
            @if($withdrawals->isNotEmpty())
                <section class="list"><h2>Withdrawal requests</h2>@foreach($withdrawals as $withdrawal)<div class="item"><strong>&#8377;{{ number_format($withdrawal->amount_paise / 100, 2) }}</strong><small>{{ ucfirst($withdrawal->status) }} &middot; {{ \Illuminate\Support\Carbon::parse($withdrawal->created_at)->format('d M Y') }}</small></div>@endforeach</section>
            @endif
            <section class="list"><h2>Points history</h2>
                @forelse($transactions as $transaction)<div class="item"><strong>{{ $transaction->points > 0 ? '+' : '' }}{{ $transaction->points }} points</strong><small>{{ $transaction->description }} &middot; {{ \Illuminate\Support\Carbon::parse($transaction->created_at)->format('d M Y') }}</small></div>@empty<p class="subtle">Your earned points will appear here.</p>@endforelse
            </section>
            <form method="POST" action="{{ route('refer-earn.logout') }}" class="actions">@csrf<button type="submit" class="secondary">Sign out</button></form>
        @else
            @if(session('password_reset_email'))
                <h2>Set a new referral password</h2>
                <p class="subtle">Verified email: {{ session('password_reset_email') }}</p>
                <form method="POST" action="{{ route('refer-earn.password') }}">@csrf
                    <label class="field" for="reset-password">New password<input id="reset-password" type="password" name="password" autocomplete="new-password" required></label>
                    <label class="field" for="reset-password-confirmation">Confirm new password<input id="reset-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" required></label>
                    <button type="submit">Update password</button>
                </form>
            @elseif(session('verified_referral_email'))
                <h2>Create your referral dashboard</h2>
                <p class="subtle">Verified email: {{ session('verified_referral_email') }}. Create a password to access your rewards and withdrawals.</p>
                <form method="POST" action="{{ route('refer-earn.profile') }}">@csrf
                    <label class="field" for="referrer-name">Your name<input id="referrer-name" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="255" required></label>
                    <label class="field" for="new-password">Password<input id="new-password" type="password" name="password" autocomplete="new-password" required></label>
                    <label class="field" for="new-password-confirmation">Confirm password<input id="new-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" required></label>
                    <p class="subtle">Use at least 8 characters with uppercase and lowercase letters, a number, and a symbol.</p>
                    <button type="submit">Create my referral dashboard</button>
                </form>
            @elseif(session('pending_referral_email'))
                <h2>Verify your email</h2>
                <p class="subtle">We sent a six-digit code to {{ session('pending_referral_email') }}. If the address belongs to a student or teacher, you&rsquo;ll continue to that existing account after verification.</p>
                <form method="POST" action="{{ route('refer-earn.claim') }}">@csrf
                    <input type="hidden" name="email" value="{{ session('pending_referral_email') }}">
                    <label class="field" for="email-code">Six-digit email code<input id="email-code" name="email_code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></label>
                    <button type="submit">Verify email</button>
                </form>
            @else
                <h2>Get your personal referral link</h2>
                <p class="subtle">Enter your email. We&rsquo;ll verify it before using any matching student or teacher account.</p>
                <form method="POST" action="{{ route('refer-earn.code') }}">@csrf
                    <label class="field" for="referrer-email">Email address<input id="referrer-email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" maxlength="255"></label>
                    <button type="submit">Email me a verification code</button>
                </form>
                <section class="list">
                    <h2>Already have a referral dashboard?</h2>
                    <form method="POST" action="{{ route('refer-earn.login') }}">@csrf
                        <label class="field" for="dashboard-email">Email address<input id="dashboard-email" name="email" type="email" value="{{ old('login_email') }}" required autocomplete="username"></label>
                        <label class="field" for="dashboard-password">Password<input id="dashboard-password" name="password" type="password" required autocomplete="current-password"></label>
                        <button type="submit" class="secondary">Sign in</button>
                    </form>
                    <form method="POST" action="{{ route('refer-earn.code') }}" class="actions">@csrf
                        <input type="hidden" name="intent" value="reset">
                        <label class="field" for="reset-email">Forgot your password? Enter your email<input id="reset-email" name="email" type="email" required autocomplete="email"></label>
                        <button type="submit" class="secondary">Verify email to reset password</button>
                    </form>
                </section>
                <p class="foot">Anyone can refer without a student account. A verified email is used to create and protect a separate referral dashboard.</p>
            @endif
        @endif
    </section>
</main>

@if($referrer)
<dialog id="share-dialog" aria-labelledby="share-dialog-title">
    <div class="share-panel">
        <div class="share-head"><div><h2 id="share-dialog-title">Share with friends</h2><p>Choose an app or copy your invite.</p></div><button class="close-share" type="button" id="close-share" aria-label="Close sharing options">&times;</button></div>
        <div class="share-options" aria-label="Sharing destinations">
            <a class="share-option" id="share-whatsapp" target="_blank" rel="noopener noreferrer"><span class="share-icon" aria-hidden="true">&#9673;</span>WhatsApp</a>
            <a class="share-option" id="share-telegram" target="_blank" rel="noopener noreferrer"><span class="share-icon" aria-hidden="true">&#10148;</span>Telegram</a>
            <a class="share-option" id="share-facebook" target="_blank" rel="noopener noreferrer"><span class="share-icon" aria-hidden="true">f</span>Facebook</a>
            <a class="share-option" id="share-x" target="_blank" rel="noopener noreferrer"><span class="share-icon" aria-hidden="true">X</span>X</a>
            <a class="share-option" id="share-linkedin" target="_blank" rel="noopener noreferrer"><span class="share-icon" aria-hidden="true">in</span>LinkedIn</a>
            <a class="share-option" id="share-reddit" target="_blank" rel="noopener noreferrer"><span class="share-icon" aria-hidden="true">r/</span>Reddit</a>
            <a class="share-option" id="share-email"><span class="share-icon" aria-hidden="true">&#9993;</span>Email</a>
            <a class="share-option" id="share-sms"><span class="share-icon" aria-hidden="true">&#9635;</span>Messages</a>
            <button class="share-option" type="button" id="share-copy"><span class="share-icon" aria-hidden="true">&#9633;</span>Copy invite</button>
        </div>
        <button class="share-option more" type="button" id="share-more"><span class="share-icon" aria-hidden="true">&#43;</span>More apps on this device</button>
    </div>
</dialog>
<script>
    const shareUrl = @json($referralLink);
    const shareMessage = document.getElementById('share-message').textContent.trim();
    const shareText = shareMessage.replace(shareUrl, '').trim();
    const encodedText = encodeURIComponent(shareText);
    const encodedUrl = encodeURIComponent(shareUrl);
    const shareStatus = document.getElementById('share-status');
    const shareDialog = document.getElementById('share-dialog');
    document.getElementById('share-whatsapp').href = `https://wa.me/?text=${encodeURIComponent(shareMessage)}`;
    document.getElementById('share-telegram').href = `https://t.me/share/url?url=${encodedUrl}&text=${encodedText}`;
    document.getElementById('share-facebook').href = `https://www.facebook.com/sharer/sharer.php?u=${encodedUrl}&quote=${encodedText}`;
    document.getElementById('share-x').href = `https://twitter.com/intent/tweet?text=${encodedText}&url=${encodedUrl}`;
    document.getElementById('share-linkedin').href = `https://www.linkedin.com/sharing/share-offsite/?url=${encodedUrl}`;
    document.getElementById('share-reddit').href = `https://www.reddit.com/submit?url=${encodedUrl}&title=${encodeURIComponent(shareText)}`;
    document.getElementById('share-email').href = `mailto:?subject=${encodeURIComponent('Refer and earn with {{ config('app.name') }}')}&body=${encodeURIComponent(shareMessage)}`;
    document.getElementById('share-sms').href = `sms:?&body=${encodeURIComponent(shareMessage)}`;
    document.getElementById('share-button').addEventListener('click', () => shareDialog.showModal());
    document.getElementById('close-share').addEventListener('click', () => shareDialog.close());
    shareDialog.addEventListener('click', event => { if (event.target === shareDialog) shareDialog.close(); });
    document.getElementById('copy-link').addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(shareUrl); shareStatus.textContent = 'Your personal link has been copied.'; }
        catch (error) { const field = document.getElementById('referral-link'); field.focus(); field.select(); shareStatus.textContent = 'Select and copy your personal link.'; }
    });
    document.getElementById('share-copy').addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(shareMessage); shareStatus.textContent = 'Invite copied. Paste it into a message to share.'; shareDialog.close(); }
        catch (error) { shareStatus.textContent = 'Copy is unavailable. Select the invitation text on this page.'; }
    });
    document.getElementById('share-more').addEventListener('click', async () => {
        if (!navigator.share) { document.getElementById('share-copy').click(); return; }
        try { await navigator.share({ title: 'Refer and earn with {{ config('app.name') }}', text: shareMessage, url: shareUrl }); shareDialog.close(); }
        catch (error) { if (error.name !== 'AbortError') shareStatus.textContent = 'Sharing is unavailable right now.'; }
    });
</script>
@endif
</body>
</html>
