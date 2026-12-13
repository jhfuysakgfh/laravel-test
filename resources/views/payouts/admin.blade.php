@extends('layouts.admin')

@section('title', 'Monthly teacher payouts')

@section('content')
    <h1>Monthly teacher payouts</h1>
    <p>Verify bank accounts, approve statements, and record transfers made through your bank or payout provider.</p>

    <section class="card" aria-labelledby="payout-accounts-heading">
        <h2 id="payout-accounts-heading">Teacher payout accounts</h2>
        @forelse($accounts as $account)
            <article class="note">
                <div>
                    <strong>{{ $account->name }}</strong>
                    <small>Account ending in {{ $account->last_four }} · {{ str_replace('_', ' ', ucfirst($account->status)) }}</small>
                    @if($account->review_note)
                        <small>{{ $account->review_note }}</small>
                    @endif
                </div>
                @if($account->status === 'pending')
                    <div>
                        @include('payouts.reveal-form', ['teacherId' => $account->teacher_id, 'accountVersion' => $account->version])
                        <details>
                            <summary>Review account</summary>
                            <form class="admin-video-action" method="POST" action="{{ route('admin.payout-accounts.review', $account->teacher_id) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="version" value="{{ $account->version }}">
                                <label>Status
                                    <select name="status">
                                        <option value="needs_correction">Needs correction</option>
                                        <option value="verified">Verified</option>
                                    </select>
                                </label>
                                <label><input type="checkbox" name="verification_confirmed" value="1"> I verified these details with the bank or payout provider.</label>
                                <label>Correction note for the teacher <input name="review_note" maxlength="255" placeholder="Describe the issue without bank details"></label>
                                <button type="submit">Save account review</button>
                            </form>
                        </details>
                    </div>
                @endif
            </article>
        @empty
            <p>No teacher has submitted a payout account.</p>
        @endforelse
        {{ $accounts->links('pagination::simple-bootstrap-5') }}
    </section>

    <section class="card" aria-labelledby="prepare-payout-heading">
        <h2 id="prepare-payout-heading">{{ $draft ? 'Edit draft statement' : 'Prepare a monthly statement' }}</h2>
        <p>Use your verified live settlement report. Test transactions and estimates from Seekhoza Earnings are excluded from this workflow.</p>
        @if($teachers->isNotEmpty())
            <form class="note-form" method="POST" action="{{ $draft ? route('admin.payouts.edit', $draft->id) : route('admin.payouts.store') }}">
                @csrf
                @if($draft)
                    @method('PUT')
                    <input type="hidden" name="teacher_id" value="{{ $draft->teacher_id }}">
                    <p>Teacher {{ $teachers->firstWhere('id', $draft->teacher_id)?->name }}</p>
                @else
                <label>Teacher
                    <select name="teacher_id" required>
                        <option value="">Select a teacher</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((string) old('teacher_id') === (string) $teacher->id)>{{ $teacher->name }}</option>
                        @endforeach
                    </select>
                </label>
                @endif
                <label>Billing month <input type="month" name="period" value="{{ old('period', $draft ? substr($draft->period, 0, 7) : '') }}" max="{{ now('Asia/Kolkata')->subMonthNoOverflow()->format('Y-m') }}" required></label>
                <label>Unique reconciliation reference <input name="reconciliation_reference" value="{{ old('reconciliation_reference', $draft?->reconciliation_reference) }}" maxlength="100" required></label>
                <label>Settled earnings before deductions (₹) <input type="number" name="gross" min="0.01" step="0.01" value="{{ old('gross', $draft ? $draft->gross_paise / 100 : '') }}" required></label>
                <label>Platform commission (₹) <input type="number" name="commission" min="0" step="0.01" value="{{ old('commission', ($draft?->commission_paise ?? 0) / 100) }}" required></label>
                <label>Fees (₹) <input type="number" name="fees" min="0" step="0.01" value="{{ old('fees', ($draft?->fees_paise ?? 0) / 100) }}" required></label>
                <label>Refunds and other deductions (₹) <input type="number" name="deductions" min="0" step="0.01" value="{{ old('deductions', ($draft?->deductions_paise ?? 0) / 100) }}" required></label>
                <label><input type="checkbox" name="live_reconciled" value="1" required> I reconciled this teacher’s live earnings and checked for prior transfers.</label>
                <button type="submit">{{ $draft ? 'Save draft' : 'Prepare statement' }}</button>
                @if($draft)
                    <a href="{{ route('admin.payouts.index') }}">Cancel edit</a>
                @endif
            </form>
        @else
            <p>Statements can be prepared once teachers have registered.</p>
        @endif
    </section>

    <section class="card" aria-labelledby="monthly-statements-heading">
        <h2 id="monthly-statements-heading">Monthly statements</h2>
        @forelse($payouts as $payout)
            <article class="note">
                <div>
                    <strong>{{ $payout->name }} · {{ \Illuminate\Support\Carbon::parse($payout->period)->format('F Y') }}</strong>
                    @include('payouts.statement-details')
                    <small>Reconciliation reference {{ $payout->reconciliation_reference }}</small>
                </div>
                <div>
                    @if(in_array($payout->status, ['draft', 'failed', 'approved'], true))
                        <form method="POST" action="{{ route('admin.payouts.update', $payout->id) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" name="action" value="{{ $payout->status === 'approved' ? 'start' : 'approve' }}">{{ match($payout->status) {
                                'approved' => 'Start manual transfer', 'failed' => 'Approve retry', default => 'Approve payout',
                            } }}</button>
                            @if($payout->status === 'approved')
                                <button type="submit" name="action" value="reopen">Return to draft</button>
                            @endif
                        </form>
                        @if($payout->status === 'draft')
                            <a href="{{ route('admin.payouts.index', ['edit' => $payout->id]) }}#prepare-payout-heading">Edit draft</a>
                        @endif
                    @elseif($payout->status === 'processing')
                        @include('payouts.reveal-form', ['teacherId' => $payout->teacher_id, 'accountVersion' => $payout->account_version])
                        <details>
                            <summary>Record successful transfer</summary>
                            <form method="POST" action="{{ route('admin.payouts.update', $payout->id) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="action" value="paid">
                                <label>Bank transfer reference <input name="transfer_reference" maxlength="100" required></label>
                                <label>Bank payment date (IST) <input type="date" name="paid_on" max="{{ now('Asia/Kolkata')->toDateString() }}" required></label>
                                <label><input type="checkbox" name="bank_confirmed" value="1" required> I confirmed the transfer succeeded.</label>
                                <button type="submit">Mark paid</button>
                            </form>
                        </details>
                        <details>
                            <summary>Record failed transfer</summary>
                            <form method="POST" action="{{ route('admin.payouts.update', $payout->id) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="action" value="failed">
                                <label>Failure reason <input name="failure_note" maxlength="255" required></label>
                                <label><input type="checkbox" name="bank_confirmed" value="1" required> I confirmed the transfer failed and no payment is pending.</label>
                                <button type="submit">Mark failed</button>
                            </form>
                        </details>
                    @endif
                </div>
            </article>
        @empty
            <p>No monthly payout statements yet.</p>
        @endforelse
        {{ $payouts->links('pagination::simple-bootstrap-5') }}
    </section>
@endsection
