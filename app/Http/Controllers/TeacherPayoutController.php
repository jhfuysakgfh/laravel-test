<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TeacherPayoutController extends Controller
{
    public function teacher(Request $request)
    {
        $user = $request->user();
        $account = DB::table('teacher_payout_accounts')->where('teacher_id', $user->id)
            ->first(['last_four', 'status', 'review_note']);
        $payouts = DB::table('teacher_payouts')->where('teacher_id', $user->id)
            ->where('status', '!=', 'draft')->latest('period')->simplePaginate(15);

        return response()->view('payouts.teacher', compact('user', 'account', 'payouts'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function saveAccount(Request $request)
    {
        $data = $request->validate([
            'account_holder' => ['required', 'string', 'max:120'],
            'account_number' => ['required', 'string', 'regex:/\A[0-9]{6,34}\z/', 'confirmed'],
            'ifsc' => ['required', 'string', 'regex:/\A[A-Z]{4}0[A-Z0-9]{6}\z/i'],
            'current_password' => ['required', 'string', 'current_password:web'],
        ]);
        $teacherId = $request->user()->id;
        $version = (string) Str::uuid();
        $bankDetails = Crypt::encryptString(json_encode([
            'holder' => $data['account_holder'],
            'number' => $data['account_number'],
            'ifsc' => strtoupper($data['ifsc']),
        ], JSON_THROW_ON_ERROR));

        DB::transaction(function () use ($teacherId, $version, $bankDetails, $data): void {
            $this->lockTeacher($teacherId);
            $payouts = DB::table('teacher_payouts')->where('teacher_id', $teacherId);
            if ((clone $payouts)->where('status', 'processing')->exists()) {
                throw ValidationException::withMessages(['account_number' => 'Wait for the transfer in progress to be reconciled before changing your account.']);
            }

            $now = now();
            $accounts = DB::table('teacher_payout_accounts');
            $accounts->upsert([[
                'teacher_id' => $teacherId,
                'version' => $version,
                'bank_details' => $bankDetails,
                'last_four' => substr($data['account_number'], -4),
                'status' => 'pending',
                'review_note' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]], ['teacher_id'], ['version', 'bank_details', 'last_four', 'status', 'review_note', 'updated_at']);

            $approved = $payouts->where('status', 'approved');
            foreach ((clone $approved)->get(['id', 'account_version']) as $payout) {
                $this->audit($teacherId, $teacherId, 'approval_reset', $payout->account_version, $payout->id);
            }
            $approved->update(['status' => 'draft', 'account_version' => null, 'account_last_four' => null, 'updated_at' => $now]);
            $this->audit($teacherId, $teacherId, 'account_submitted', $version);
        }, 3);

        return redirect()->route('teacher.payouts.index')->with('success', 'Your payout account was submitted for verification.');
    }

    public function admin(Request $request)
    {
        $edit = $request->validate(['edit' => ['nullable', 'integer', 'min:1']])['edit'] ?? null;
        $draft = $edit === null ? null : DB::table('teacher_payouts')->where('status', 'draft')->find($edit);
        abort_if($edit !== null && $draft === null, 404);
        $teachers = User::where('role', 'teacher')->orderBy('name')->get(['id', 'name']);
        $accounts = DB::table('teacher_payout_accounts as accounts')->join('users', 'users.id', '=', 'accounts.teacher_id')
            ->select('accounts.teacher_id', 'accounts.version', 'accounts.last_four', 'accounts.status', 'accounts.review_note', 'users.name')
            ->latest('accounts.updated_at')->simplePaginate(15, ['*'], 'accounts_page');
        $payouts = DB::table('teacher_payouts as payouts')->join('users', 'users.id', '=', 'payouts.teacher_id')
            ->select('payouts.*', 'users.name')->latest('payouts.period')->latest('payouts.id')->simplePaginate(15);

        return response()->view('payouts.admin', compact('teachers', 'accounts', 'payouts', 'draft'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function revealAccount(Request $request, int $teacher)
    {
        $data = $request->validate([
            'version' => ['required', 'uuid'],
            'current_password' => ['required', 'string', 'current_password:web'],
        ]);

        [$name, $details] = DB::transaction(function () use ($request, $teacher, $data): array {
            $user = $this->lockTeacher($teacher);
            $account = DB::table('teacher_payout_accounts')->where('teacher_id', $teacher)->first();
            abort_unless($account && $account->version === $data['version'], 409, 'The teacher updated this account. Reload the payout page.');
            abort_unless($account->status === 'pending' || DB::table('teacher_payouts')
                ->where('teacher_id', $teacher)->where('status', 'processing')->where('account_version', $account->version)->exists(), 403);
            $details = json_decode(Crypt::decryptString($account->bank_details), true, flags: JSON_THROW_ON_ERROR);
            $this->audit($teacher, $request->user()->id, 'account_viewed', $account->version);

            return [$user->name, $details];
        }, 3);

        return response()->view('payouts.bank-details', compact('name', 'details'))
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function reviewAccount(Request $request, int $teacher)
    {
        $data = $request->validate([
            'version' => ['required', 'uuid'],
            'status' => ['required', Rule::in(['verified', 'needs_correction'])],
            'verification_confirmed' => ['accepted_if:status,verified'],
            'review_note' => ['required_if:status,needs_correction', 'nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $teacher, $data): void {
            $this->lockTeacher($teacher);
            $updated = DB::table('teacher_payout_accounts')->where('teacher_id', $teacher)
                ->where('version', $data['version'])->where('status', 'pending')->update([
                    'status' => $data['status'],
                    'review_note' => $data['status'] === 'needs_correction' ? $data['review_note'] : null,
                    'updated_at' => now(),
                ]);
            abort_unless($updated === 1, 409, 'This account submission has changed. Reload the payout page.');
            $this->audit($teacher, $request->user()->id, 'account_'.$data['status'], $data['version']);
        }, 3);

        return back()->with('success', 'Payout account review saved.');
    }

    public function saveStatement(Request $request, ?int $payout = null)
    {
        $data = $request->validate([
            'teacher_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'teacher')],
            'period' => ['required', 'date_format:Y-m', 'before:'.now('Asia/Kolkata')->startOfMonth()->toDateString()],
            'reconciliation_reference' => ['required', 'string', 'max:100', 'regex:/\A[A-Za-z0-9._\/-]+\z/'],
            'gross' => ['required', 'numeric', 'decimal:0,2', 'between:0.01,99999999.99'],
            'commission' => ['required', 'numeric', 'decimal:0,2', 'between:0,99999999.99'],
            'fees' => ['required', 'numeric', 'decimal:0,2', 'between:0,99999999.99'],
            'deductions' => ['required', 'numeric', 'decimal:0,2', 'between:0,99999999.99'],
            'live_reconciled' => ['accepted'],
        ]);
        $gross = (int) round($data['gross'] * 100);
        $commission = (int) round($data['commission'] * 100);
        $fees = (int) round($data['fees'] * 100);
        $deductions = (int) round($data['deductions'] * 100);
        $net = $gross - $commission - $fees - $deductions;
        if ($net <= 0) {
            throw ValidationException::withMessages(['gross' => 'The net payout must be greater than zero.']);
        }

        try {
            DB::transaction(function () use ($request, $data, $gross, $commission, $fees, $deductions, $net, $payout): void {
                $teacher = $this->lockTeacher((int) $data['teacher_id']);
                $values = [
                    'teacher_id' => $teacher->id,
                    'period' => Carbon::createFromFormat('!Y-m', $data['period'], 'Asia/Kolkata')->toDateString(),
                    'reconciliation_reference' => strtoupper($data['reconciliation_reference']),
                    'gross_paise' => $gross,
                    'commission_paise' => $commission,
                    'fees_paise' => $fees,
                    'deductions_paise' => $deductions,
                    'net_paise' => $net,
                    'status' => 'draft',
                    'updated_at' => now(),
                ];
                if ($payout === null) {
                    $id = DB::table('teacher_payouts')->insertGetId($values + ['created_at' => now()]);
                    $this->audit($teacher->id, $request->user()->id, 'statement_created', payoutId: $id);
                } else {
                    $updated = DB::table('teacher_payouts')->where('id', $payout)->where('teacher_id', $teacher->id)
                        ->where('status', 'draft')->update($values);
                    abort_unless($updated === 1, 409, 'Only a draft belonging to this teacher can be edited.');
                    $this->audit($teacher->id, $request->user()->id, 'statement_updated', payoutId: $payout);
                }
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['period' => 'This teacher and month or reconciliation reference already has a payout statement.']);
        }

        return redirect()->route('admin.payouts.index')->with('success', 'Monthly statement prepared for approval.');
    }

    public function updateStatement(Request $request, int $payout)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reopen', 'start', 'paid', 'failed'])],
            'transfer_reference' => ['required_if:action,paid', 'nullable', 'string', 'max:100', 'regex:/\A[A-Za-z0-9._\/-]+\z/'],
            'paid_on' => ['required_if:action,paid', 'nullable', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Kolkata')->toDateString()],
            'failure_note' => ['required_if:action,failed', 'nullable', 'string', 'max:255'],
            'bank_confirmed' => ['accepted_if:action,paid,failed'],
        ]);
        $teacher = DB::table('teacher_payouts')->where('id', $payout)->value('teacher_id');
        abort_if($teacher === null, 404);

        try {
            DB::transaction(function () use ($request, $teacher, $payout, $data): void {
                $this->lockTeacher((int) $teacher);
                $query = DB::table('teacher_payouts')->where('id', $payout);
                $statement = $query->lockForUpdate()->first();
                abort_unless($statement, 404);
                $next = match ($data['action']) {
                    'approve' => in_array($statement->status, ['draft', 'failed'], true) ? 'approved' : null,
                    'reopen' => $statement->status === 'approved' ? 'draft' : null,
                    'start' => $statement->status === 'approved' ? 'processing' : null,
                    'paid', 'failed' => $statement->status === 'processing' ? $data['action'] : null,
                };
                abort_unless($next, 409, 'This payout status changed. Reload the payout page.');

                $updates = ['status' => $next, 'updated_at' => now()];
                if (in_array($next, ['approved', 'processing'], true)) {
                    $account = DB::table('teacher_payout_accounts')->where('teacher_id', $teacher)->first();
                    if (!$account || $account->status !== 'verified'
                        || ($next === 'processing' && $account->version !== $statement->account_version)) {
                        throw ValidationException::withMessages(['action' => 'A current, verified payout account is required.']);
                    }
                    $updates += ['account_version' => $account->version, 'account_last_four' => $account->last_four, 'failure_note' => null];
                } elseif ($next === 'paid') {
                    $updates += [
                        'transfer_reference' => strtoupper($data['transfer_reference']),
                        'paid_at' => Carbon::createFromFormat('!Y-m-d', $data['paid_on'], 'Asia/Kolkata')->setTimezone(config('app.timezone')),
                    ];
                } elseif ($next === 'failed') {
                    $updates += ['failure_note' => $data['failure_note']];
                } else {
                    $updates += ['account_version' => null, 'account_last_four' => null];
                }

                $query->update($updates);
                $this->audit((int) $teacher, $request->user()->id, 'payout_'.$next,
                    $updates['account_version'] ?? $statement->account_version, $payout);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['transfer_reference' => 'This transfer reference was already recorded.']);
        }

        return back()->with('success', 'Payout status updated.');
    }

    private function lockTeacher(int $teacher): User
    {
        return User::where('role', 'teacher')->lockForUpdate()->findOrFail($teacher);
    }

    private function audit(int $teacher, int $actor, string $action, ?string $version = null, ?int $payoutId = null): void
    {
        DB::table('teacher_payout_events')->insert([
            'teacher_id' => $teacher,
            'actor_id' => $actor,
            'action' => $action,
            'account_version' => $version,
            'payout_id' => $payoutId,
            'created_at' => now(),
        ]);
    }
}
