@if($demoRenewals->isNotEmpty() || $batchRenewals->isNotEmpty())
    <section class="workspace-card" aria-labelledby="subscription-reminders">
        <h2 id="subscription-reminders">Subscription reminders</h2>
        <p>Renew in the last 7 days to keep your remaining time. Your next period starts when your current access ends.</p>
        @foreach($demoRenewals as $renewal)
            <article class="note">
                <div>
                    <strong>{{ $renewal->demoVideo->title }}</strong>
                    <small>{{ $renewal->expires_at->gt($now) ? 'Access ends' : 'Access ended' }} {{ $renewal->expires_at->timezone('Asia/Kolkata')->format('d M Y, g:i A') }} IST</small>
                </div>
                <a class="workspace-button" href="{{ route('student.demo-videos.checkout', $renewal->demoVideo) }}#razorpay-checkout-heading">
                    {{ $renewal->expires_at->gt($now) ? 'Renew and pay' : 'Reactivate subscription' }}
                    @if($renewal->demoVideo->studentPriceInPaise() >= 100)
                        · ₹{{ number_format($renewal->demoVideo->studentPriceInPaise() / 100, 2) }}
                    @endif
                </a>
            </article>
        @endforeach
        @foreach($batchRenewals as $renewal)
            @php($expiry = \Illuminate\Support\Carbon::parse($renewal->expires_at))
            <article class="note">
                <div>
                    <strong>{{ $renewal->title }} · {{ $renewal->batch_name }}</strong>
                    <small>{{ $expiry->gt($now) ? 'Access ends' : 'Access ended' }} {{ $expiry->timezone('Asia/Kolkata')->format('d M Y, g:i A') }} IST</small>
                </div>
                <a class="workspace-button" href="{{ route('student.marketplace.index', ['course_id' => $renewal->course_id]) }}#batch-{{ $renewal->batch_id }}">
                    {{ $expiry->gt($now) ? 'Renew and pay' : 'Reactivate subscription' }}
                    · ₹{{ number_format(\App\Services\MarketplaceEarnings::studentTotal((int) $renewal->monthly_paise) / 100, 2) }}
                </a>
            </article>
        @endforeach
    </section>
@endif
