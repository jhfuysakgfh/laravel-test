<section class="market-batch" id="batch-{{ $batch->id }}">
    @php
        $subscription = $subscriptions->get($batch->id);
        $active = $activeBatches->contains($batch->id);
        $batchSessions = $sessions->get($batch->id, collect());
        $local = fn ($value) => \Illuminate\Support\Carbon::parse($value)->setTimezone('Asia/Kolkata')->format('d M Y, g:i A');
    @endphp
    <h3>{{ $batch->name }}</h3>
    <p>{{ $batch->starts_on }} to {{ $batch->ends_on }}</p>
    @if($batchSessions->isNotEmpty())
        <p>{{ $batchSessions->whereNotNull('completed_at')->count() }} of {{ $batchSessions->count() }} scheduled sessions completed</p>
    @endif
    @if($role === 'teacher')
        <details>
            <summary>Schedule a live class</summary>
            <form method="post" class="market-form" action="{{ route($prefix.'schedule', $batch->id) }}">
                @csrf
                <label>Topic <input name="topic" maxlength="150" required></label>
                <label>Meeting link <input name="meeting_url" type="url" required></label>
                <label>Starts (IST) <input type="datetime-local" name="starts_at" required></label>
                <label>Ends (IST) <input type="datetime-local" name="ends_at" required></label>
                <button>Schedule class</button>
            </form>
        </details>
    @endif
    @if($role === 'student')
        @if($subscription)
            <p>Access window (IST) {{ $local($subscription->starts_at) }} to {{ $local($subscription->expires_at) }}</p>
            @if($active && \Illuminate\Support\Carbon::parse($subscription->expires_at)->lte(now()->addWeek()))
                <p role="status">Your subscription expires within 7 days.</p>
            @endif
        @endif
        @php($closing = \Illuminate\Support\Carbon::parse($batch->ends_on, 'Asia/Kolkata')->addDay())
        @php($expiry = $subscription ? \Illuminate\Support\Carbon::parse($subscription->expires_at) : null)
        @if(now()->lt($closing) && (!$expiry || ($expiry->lt($closing) && $expiry->lte(now()->addWeek()))))
            @if($expiry?->isFuture())
                <p>After payment, your access will extend to {{ $local(\App\Services\SubscriptionPeriod::end($expiry)->min($closing)) }} IST.</p>
            @endif
            <form method="post" action="{{ route($prefix.'checkout', $batch->id) }}">
                @csrf
                @if(!\App\Services\RazorpayMode::live() && app()->environment('local', 'testing') && !config('services.razorpay.enabled'))
                    <p class="field-help">Checkout preview. No money will be charged.</p>
                @endif
                <button>{{ $subscription ? ($expiry->isFuture() ? 'Renew and pay' : 'Reactivate subscription') : 'Subscribe' }} · {{ $money($studentPrice) }}</button>
            </form>
            <p>One month of access, ending earlier if the batch finishes first.</p>
        @endif
    @endif
    @foreach($batchSessions as $session)
        <div class="market-resource">
            <span>{{ $session->topic }} · {{ $local($session->starts_at) }} IST</span>
            @if($session->completed_at)
                <span>Completed</span>
            @elseif($role === 'teacher' && now()->gte($session->ends_at))
                <form method="post" action="{{ route($prefix.'complete', $session->id) }}">
                    @csrf
                    <button>Mark topic complete</button>
                </form>
            @endif
            @if(now()->lt($session->ends_at) && ($role !== 'student' || ($active && now()->gte($session->starts_at))))
                <a href="{{ route($prefix.'meeting', $session->id) }}">Join class</a>
            @endif
            @if($role === 'teacher' && now()->lt($session->ends_at))
                <form method="post" action="{{ route($prefix.'cancel', $session->id) }}">
                    @csrf
                    <button>Cancel class</button>
                </form>
            @endif
        </div>
    @endforeach
</section>
