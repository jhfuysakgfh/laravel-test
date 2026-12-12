@php($money = fn ($paise) => '₹'.number_format($paise / 100, 2))
<small>{{ ucfirst($payout->status) }} · Net payout {{ $money($payout->net_paise) }}</small>
<small>@if(auth()->user()->isAdmin()) Gross {{ $money($payout->gross_paise) }} · Commission {{ $money($payout->commission_paise) }} · @endif Fees {{ $money($payout->fees_paise) }} · Refunds and other deductions {{ $money($payout->deductions_paise) }}</small>
@if($payout->account_last_four)
    <small>Account ending in {{ $payout->account_last_four }}</small>
@endif
@if($payout->paid_at)
    <small>Paid {{ \Illuminate\Support\Carbon::parse($payout->paid_at)->timezone('Asia/Kolkata')->format('d M Y') }} · Reference {{ $payout->transfer_reference }}</small>
@endif
@if($payout->failure_note)
    <small>{{ $payout->failure_note }}</small>
@endif
