<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Share {{ config('app.name') }} with friends and discover the Refer & Earn program.">
    <title>Refer &amp; earn | {{ config('app.name') }}</title>
    <style>
        :root { color-scheme: light; font-family: Inter, ui-sans-serif, system-ui, sans-serif; color: #102d37; background: #f5f8f7; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; }
        .card { width: min(100%, 760px); overflow: hidden; border-radius: 28px; background: white; box-shadow: 0 24px 70px #133b371a; }
        .hero { position: relative; padding: clamp(30px, 7vw, 64px); color: white; background: radial-gradient(circle at 85% 15%, #ffd779 0 7%, transparent 7.5%), linear-gradient(130deg, #0b5149, #087d69 62%, #19a783); }
        .eyebrow { display: inline-flex; padding: 8px 12px; border: 1px solid #ffffff55; border-radius: 99px; background: #ffffff18; font-size: .82rem; font-weight: 700; letter-spacing: .04em; }
        h1 { max-width: 560px; margin: 22px 0 12px; font-size: clamp(2.4rem, 8vw, 4.6rem); line-height: .98; letter-spacing: -.055em; }
        h1 span { color: #ffe08a; white-space: nowrap; }
        .hero p { max-width: 530px; margin: 0; color: #e1f6ee; font-size: 1.08rem; line-height: 1.6; }
        .content { padding: clamp(24px, 6vw, 44px); }
        .template { padding: 19px 20px; border: 1px solid #d8e8e2; border-radius: 16px; background: #f4faf7; line-height: 1.65; white-space: pre-line; }
        .actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 22px; }
        button, .join { min-height: 50px; display: inline-flex; align-items: center; justify-content: center; gap: 9px; padding: 0 20px; border: 0; border-radius: 12px; font: inherit; font-weight: 750; text-decoration: none; cursor: pointer; }
        button { color: #123b32; background: #ffd66f; box-shadow: 0 7px 18px #e9b73433; }
        .join { color: #0c6654; background: #eaf6f0; }
        .hint { min-height: 1.5em; margin: 12px 0 0; color: #506a62; font-size: .9rem; }
        .foot { margin-top: 24px; padding-top: 18px; border-top: 1px solid #e6eeea; color: #62756f; font-size: .88rem; line-height: 1.5; }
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
        @media (max-width: 480px) { body { padding: 12px; } .actions > * { width: 100%; } }
    </style>
</head>
<body>
<main class="card">
    <section class="hero">
        <span class="eyebrow">✨ GOOD THINGS ARE BETTER SHARED</span>
        <h1>Learn more.<br>Share more.<br><span>Earn up to ₹500.</span></h1>
        <p>Know someone who would love better learning? Send them this invite and help them get started with {{ config('app.name') }}.</p>
    </section>
    <section class="content">
        <h2>Your share message</h2>
        <div class="template" id="share-message">🎓 Let’s make learning better together!

Join {{ config('app.name') }} for online classes, demo lessons and study materials. Refer someone and earn up to ₹500!* 

Get started: {{ route('student.register') }}

*Rewards are subject to the program’s eligibility and terms.</div>
        <div class="actions">
            <button type="button" id="share-button" aria-label="Share the Refer and Earn invitation">↗ Share invite</button>
            <a class="join" href="{{ route('student.register') }}">Explore learning</a>
        </div>
        <p class="hint" id="share-status" role="status" aria-live="polite"></p>
        <dialog id="share-dialog" aria-labelledby="share-dialog-title">
            <div class="share-panel">
                <div class="share-head">
                    <div><h2 id="share-dialog-title">Share with friends</h2><p>Choose an app or copy your invite.</p></div>
                    <button class="close-share" type="button" id="close-share" aria-label="Close sharing options">×</button>
                </div>
                <div class="share-options" aria-label="Sharing destinations">
                    <a class="share-option" id="share-whatsapp" target="_blank" rel="noopener noreferrer"><span class="share-icon" aria-hidden="true">◉</span>WhatsApp</a>
                    <a class="share-option" id="share-telegram" target="_blank" rel="noopener noreferrer"><span class="share-icon" aria-hidden="true">➤</span>Telegram</a>
                    <a class="share-option" id="share-facebook" target="_blank" rel="noopener noreferrer"><span class="share-icon" aria-hidden="true">f</span>Facebook</a>
                    <a class="share-option" id="share-x" target="_blank" rel="noopener noreferrer"><span class="share-icon" aria-hidden="true">𝕏</span>X</a>
                    <a class="share-option" id="share-linkedin" target="_blank" rel="noopener noreferrer"><span class="share-icon" aria-hidden="true">in</span>LinkedIn</a>
                    <a class="share-option" id="share-reddit" target="_blank" rel="noopener noreferrer"><span class="share-icon" aria-hidden="true">r/</span>Reddit</a>
                    <a class="share-option" id="share-email"><span class="share-icon" aria-hidden="true">✉</span>Email</a>
                    <a class="share-option" id="share-sms"><span class="share-icon" aria-hidden="true">▣</span>Messages</a>
                    <button class="share-option" type="button" id="share-copy"><span class="share-icon" aria-hidden="true">▢</span>Copy invite</button>
                </div>
                <button class="share-option more" type="button" id="share-more"><span class="share-icon" aria-hidden="true">＋</span>More apps on this device</button>
            </div>
        </dialog>
        <p class="foot">Anyone can share this invitation from the website. Referral rewards and balance tracking are available through an eligible referral account.</p>
    </section>
</main>
<script>
    const shareButton = document.getElementById('share-button');
    const shareMessage = document.getElementById('share-message').textContent.trim();
    const shareStatus = document.getElementById('share-status');
    const shareDialog = document.getElementById('share-dialog');
    const shareUrl = @json(route('student.register'));
    const shareText = shareMessage.replace(shareUrl, '').trim();
    const encodedText = encodeURIComponent(shareText);
    const encodedUrl = encodeURIComponent(shareUrl);
    document.getElementById('share-whatsapp').href = `https://wa.me/?text=${encodeURIComponent(shareMessage)}`;
    document.getElementById('share-telegram').href = `https://t.me/share/url?url=${encodedUrl}&text=${encodedText}`;
    document.getElementById('share-facebook').href = `https://www.facebook.com/sharer/sharer.php?u=${encodedUrl}&quote=${encodedText}`;
    document.getElementById('share-x').href = `https://twitter.com/intent/tweet?text=${encodedText}&url=${encodedUrl}`;
    document.getElementById('share-linkedin').href = `https://www.linkedin.com/sharing/share-offsite/?url=${encodedUrl}`;
    document.getElementById('share-reddit').href = `https://www.reddit.com/submit?url=${encodedUrl}&title=${encodeURIComponent(shareText)}`;
    document.getElementById('share-email').href = `mailto:?subject=${encodeURIComponent('Refer and earn with {{ config('app.name') }}')}&body=${encodeURIComponent(shareMessage)}`;
    document.getElementById('share-sms').href = `sms:?&body=${encodeURIComponent(shareMessage)}`;
    shareButton.addEventListener('click', async () => {
        shareDialog.showModal();
        return;
        if (navigator.share) {
            try {
                await navigator.share({ title: 'Earn up to ₹500 with {{ config('app.name') }}', text: shareMessage });
                shareStatus.textContent = 'Invite ready to share.';
            } catch (error) {
                if (error.name !== 'AbortError') shareStatus.textContent = 'Sharing is unavailable right now. You can copy the message below.';
            }
            return;
        }
        try {
            await navigator.clipboard.writeText(shareMessage);
            shareStatus.textContent = 'Invite copied. Paste it into a message to share.';
        } catch (error) {
            shareStatus.textContent = 'Select and copy the invitation text above to share it.';
        }
    });
    document.getElementById('close-share').addEventListener('click', () => shareDialog.close());
    shareDialog.addEventListener('click', event => {
        if (event.target === shareDialog) shareDialog.close();
    });
    document.getElementById('share-copy').addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(shareMessage);
            shareStatus.textContent = 'Invite copied. Paste it into a message to share.';
            shareDialog.close();
        } catch (error) {
            shareStatus.textContent = 'Copy is unavailable. Select the invitation text on this page.';
        }
    });
    document.getElementById('share-more').addEventListener('click', async () => {
        if (!navigator.share) {
            try {
                await navigator.clipboard.writeText(shareMessage);
                shareStatus.textContent = 'Invite copied. Paste it into a message to share.';
                shareDialog.close();
            } catch (error) {
                shareStatus.textContent = 'Choose one of the listed destinations to share your invite.';
            }
            return;
        }
        try {
            await navigator.share({ title: 'Refer and earn with {{ config('app.name') }}', text: shareMessage });
            shareStatus.textContent = 'Invite ready to share.';
            shareDialog.close();
        } catch (error) {
            if (error.name !== 'AbortError') shareStatus.textContent = 'Sharing is unavailable right now.';
        }
    });
</script>
</body>
</html>
