<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReferralController extends Controller
{
    private const WITHDRAWAL_MINIMUM = 5000;

    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user->referral_code) {
            do {
                $code = strtoupper(\Illuminate\Support\Str::random(10));
            } while (DB::table('users')->where('referral_code', $code)->exists());
            DB::table('users')->where('id', $user->id)->whereNull('referral_code')->update(['referral_code' => $code]);
            $user->refresh();
        }
        $points = (int) DB::table('referral_point_transactions')->where('user_id', $user->id)->sum('points');
        $referrals = DB::table('referral_rewards')->join('users', 'users.id', '=', 'referral_rewards.referred_student_id')
            ->where('referrer_id', $user->id)->select('users.name', 'referral_rewards.status', 'referral_rewards.created_at', 'referral_rewards.qualified_at')
            ->latest('referral_rewards.id')->get();
        $transactions = DB::table('referral_point_transactions')->where('user_id', $user->id)->latest()->limit(30)->get();
        $withdrawals = DB::table('referral_withdrawals')->where('user_id', $user->id)->latest()->get();

        $referralLink = route('register', ['role' => 'student', 'ref' => $user->referral_code]);
        return view('student.referrals', compact('user', 'points', 'referrals', 'transactions', 'withdrawals', 'referralLink'));
    }

    public function withdraw(Request $request)
    {
        $data = $request->validate(['payout_details' => ['required', 'string', 'min:5', 'max:1000']]);
        $user = $request->user();

        DB::transaction(function () use ($user, $data) {
            $locked = $user->newQuery()->lockForUpdate()->findOrFail($user->id);
            $balance = (int) DB::table('referral_point_transactions')->where('user_id', $locked->id)->sum('points');
            if ($balance < self::WITHDRAWAL_MINIMUM) {
                throw ValidationException::withMessages(['payout_details' => 'You need at least 5,000 available points to request a withdrawal.']);
            }

            $withdrawalId = DB::table('referral_withdrawals')->insertGetId([
                'user_id' => $locked->id, 'points' => $balance, 'amount_paise' => $balance * 10,
                'payout_details' => $data['payout_details'], 'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('referral_point_transactions')->insert([
                'user_id' => $locked->id, 'withdrawal_id' => $withdrawalId, 'points' => -$balance,
                'kind' => 'withdrawal', 'description' => 'Withdrawal request submitted', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }, attempts: 3);

        return back()->with('success', 'Your withdrawal request has been submitted for processing.');
    }
}
