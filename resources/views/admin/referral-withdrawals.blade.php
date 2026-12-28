@extends('layouts.admin')

@section('title', 'Referral withdrawals')

@section('content')
    <h1>Referral withdrawals</h1>
    <section class="workspace-card">
        @forelse($withdrawals as $item)
            <article class="note">
                <div><strong>{{ $item->name }} · ₹{{ number_format($item->amount_paise / 100, 2) }} ({{ number_format($item->points) }} points)</strong>
                    <small>{{ $item->email }} · {{ ucfirst($item->status) }} · {{ $item->payout_details }}</small>
                    @if($item->admin_note)<small>{{ $item->admin_note }}</small>@endif
                </div>
                @if($item->status === 'pending')
                    <div class="note-actions">
                        @foreach(['paid' => 'Mark paid', 'rejected' => 'Reject and return points'] as $status => $label)
                            <form method="POST" action="{{ route('admin.referral-withdrawals.update', $item->id) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $status }}">
                                <button class="workspace-button" type="submit">{{ $label }}</button>
                            </form>
                        @endforeach
                    </div>
                @endif
            </article>
        @empty
            <p class="empty">No withdrawal requests.</p>
        @endforelse
        {{ $withdrawals->links() }}
    </section>
@endsection
