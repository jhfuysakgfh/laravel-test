<?php

namespace App\Http\Controllers;

use App\Services\SignupVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PublicReferralController extends Controller
{
    private const WITHDRAWAL_MINIMUM = 5000;

    public function index(Request $request)
    {
        $referrer = $request->session()->get('public_referrer_id')
            ? DB::table('public_referrers')->find($request->session()->get('public_referrer_id'))
            : null;
        $points = $referrer
            ? (int) DB::table('referral_point_transactions')->where('public_referrer_id', $referrer->id)->sum('points')
            : 0;
        $referrals = $referrer
            ? DB::table('referral_rewards')->join('users', 'users.id', '=', 'referral_rewards.referred_student_id')
                ->where('public_referrer_id', $referrer->id)
                ->select('users.name', 'referral_rewards.status', 'referral_rewards.created_at', 'referral_rewards.qualified_at')
                ->latest('referral_rewards.id')->get()
            : collect();
        $transactions = $referrer
            ? DB::table('referral_point_transactions')->where('public_referrer_id', $referrer->id)->latest()->limit(30)->get()
            : collect();
        $withdrawals = $referrer
            ? DB::table('referral_withdrawals')->where('public_referrer_id', $referrer->id)->latest()->get()
            : collect();
        $referralLink = $referrer
            ? route('student.register', ['ref' => $referrer->referral_code])
            : route('student.register');

        return view('public-referrals', compact('referrer', 'points', 'referrals', 'transactions', 'withdrawals', 'referralLink'));
    }

    public function sendCode(Request $request, SignupVerification $verification)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);
        $verification->send(strtolower($data['email']));

        return back()->withInput()->with('referral_code_sent', true)
            ->with('success', 'Check your email for a six-digit code. It expires in 10 minutes.');
    }

    public function claim(Request $request, SignupVerification $verification)
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'email_code' => ['required', 'digits:6'],
        ]);
        $email = strtolower($data['email']);
        $verification->consume($email, $data['email_code']);

        $referrer = DB::transaction(function () use ($email, $data) {
            $existing = DB::table('public_referrers')->where('email', $email)->lockForUpdate()->first();
            if ($existing) {
                if (!empty($data['name']) && $existing->name !== $data['name']) {
                    DB::table('public_referrers')->where('id', $existing->id)->update([
                        'name' => $data['name'], 'updated_at' => now(),
                    ]);
                }
                return DB::table('public_referrers')->find($existing->id);
            }

            do {
                $code = Str::upper(Str::random(10));
            } while (DB::table('users')->where('referral_code', $code)->exists()
                || DB::table('public_referrers')->where('referral_code', $code)->exists());

            $id = DB::table('public_referrers')->insertGetId([
                'name' => $data['name'] ?: 'Referrer', 'email' => $email, 'referral_code' => $code,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return DB::table('public_referrers')->find($id);
        }, attempts: 3);

        $request->session()->put('public_referrer_id', $referrer->id);
        $request->session()->forget('referral_code_sent');
        $request->session()->regenerate();

        return redirect()->route('refer-earn')->with('success', 'Your personal invite link is ready to share.');
    }

    public function withdraw(Request $request)
    {
        $data = $request->validate(['payout_details' => ['required', 'string', 'min:5', 'max:1000']]);
        $referrerId = (int) $request->session()->get('public_referrer_id');
        abort_unless($referrerId, 403);

        DB::transaction(function () use ($referrerId, $data) {
            DB::table('public_referrers')->where('id', $referrerId)->lockForUpdate()->firstOrFail();
            $balance = (int) DB::table('referral_point_transactions')->where('public_referrer_id', $referrerId)->sum('points');
            if ($balance < self::WITHDRAWAL_MINIMUM) {
                throw ValidationException::withMessages(['payout_details' => 'You need at least 5,000 available points to request a withdrawal.']);
            }

            $withdrawalId = DB::table('referral_withdrawals')->insertGetId([
                'public_referrer_id' => $referrerId, 'points' => $balance, 'amount_paise' => $balance * 10,
                'payout_details' => $data['payout_details'], 'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('referral_point_transactions')->insert([
                'public_referrer_id' => $referrerId, 'withdrawal_id' => $withdrawalId, 'points' => -$balance,
                'kind' => 'withdrawal', 'description' => 'Withdrawal request submitted', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }, attempts: 3);

        return back()->with('success', 'Your withdrawal request has been submitted for processing.');
    }
}
