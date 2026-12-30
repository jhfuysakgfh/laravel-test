<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SignupVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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
        if ($referrer?->linked_user_id) {
            $user = User::find($referrer->linked_user_id);
            $request->session()->forget('public_referrer_id');
            if ($user && in_array($user->role, ['student', 'teacher'], true)) {
                $request->session()->flash('url.intended', route($user->role.'.referrals.index'));
                return redirect()->route($user->role.'.login')->with('success', 'Sign in to your existing account to see your referral dashboard.');
            }
            $referrer = null;
        }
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
            ? route('register', ['role' => 'student', 'ref' => $referrer->referral_code])
            : route('student.register');

        return view('public-referrals', compact('referrer', 'points', 'referrals', 'transactions', 'withdrawals', 'referralLink'));
    }

    public function sendCode(Request $request, SignupVerification $verification)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'intent' => ['nullable', 'in:reset'],
        ]);
        $email = strtolower($data['email']);
        $verification->send($email);
        $request->session()->put('pending_referral_email', $email);
        if (($data['intent'] ?? null) === 'reset') {
            $request->session()->put('referral_code_intent', 'reset');
        } else {
            $request->session()->forget('referral_code_intent');
        }

        $message = 'Check your email for a six-digit code. It expires in 10 minutes.';
        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : back()->withInput()->with('referral_code_sent', true)->with('success', $message);
    }

    public function verifyEmail(Request $request, SignupVerification $verification)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'email_code' => ['required', 'digits:6'],
        ]);
        $email = strtolower($data['email']);
        $verification->consume($email, $data['email_code']);

        $account = User::query()->whereRaw('LOWER(email) = ?', [$email])
            ->whereIn('role', ['student', 'teacher'])->first();
        if ($account) {
            if ($request->user() && (int) $request->user()->id !== (int) $account->id) {
                $request->session()->forget(['pending_referral_email', 'referral_code_sent', 'referral_code_intent']);
                return redirect()->route('refer-earn')
                    ->withErrors(['email' => 'Sign out of the current account before using a different account email.']);
            }
            DB::table('public_referrers')->where('email', $email)->whereNull('linked_user_id')->update([
                'linked_user_id' => $account->id, 'updated_at' => now(),
            ]);
            $request->session()->forget(['public_referrer_id', 'verified_referral_email', 'pending_referral_email', 'referral_code_sent', 'referral_code_intent']);
            if ($request->user()?->is($account)) {
                return redirect()->route($account->role.'.referrals.index')
                    ->with('success', 'Your verified email is connected to this referral dashboard.');
            }
            $request->session()->flashInput(['identifier' => $account->email]);
            return redirect()->route($account->role.'.login')
                ->with('success', 'Email verified. Sign in to your existing account to use your referral dashboard.');
        }

        $existingReferrer = DB::table('public_referrers')->where('email', $email)->first();
        if ($existingReferrer) {
            $request->session()->put('password_reset_email', $email);
            $request->session()->forget(['verified_referral_email', 'pending_referral_email', 'referral_code_sent', 'referral_code_intent']);
            return redirect()->route('refer-earn')->with('referral_password_reset', true)
                ->with('success', 'Email verified. Set a new password for your referral dashboard.');
        }

        if ($request->session()->get('referral_code_intent') === 'reset') {
            $request->session()->forget(['pending_referral_email', 'referral_code_sent', 'referral_code_intent']);
            return redirect()->route('refer-earn')->withErrors(['email' => 'No public referral profile was found for that verified email.']);
        }

        $request->session()->put('verified_referral_email', $email);
        $request->session()->forget(['pending_referral_email', 'referral_code_sent', 'referral_code_intent']);
        $request->session()->forget('password_reset_email');

        return redirect()->route('refer-earn')->with('referral_profile_create', true)
            ->with('success', 'Email verified. Create your referral profile password.');
    }

    public function createProfile(Request $request)
    {
        $email = $request->session()->get('verified_referral_email');
        abort_unless($email, 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::min(8)->max(72)->mixedCase()->numbers()->symbols()],
        ]);

        $id = DB::transaction(function () use ($email, $data) {
            if (User::query()->whereRaw('LOWER(email) = ?', [$email])->whereIn('role', ['student', 'teacher'])->exists()) {
                throw ValidationException::withMessages(['email' => 'This email belongs to an existing student or teacher account. Sign in to that account instead.']);
            }
            $existing = DB::table('public_referrers')->where('email', $email)->lockForUpdate()->first();
            if ($existing) {
                throw ValidationException::withMessages(['email' => 'A referral profile already exists. Sign in or reset its password.']);
            }
            do {
                $code = Str::upper(Str::random(10));
            } while (DB::table('users')->where('referral_code', $code)->exists()
                || DB::table('public_referrers')->where('referral_code', $code)->exists());

            return DB::table('public_referrers')->insertGetId([
                'name' => $data['name'], 'email' => $email, 'referral_code' => $code,
                'password' => Hash::make($data['password']), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }, attempts: 3);

        $request->session()->forget(['verified_referral_email', 'password_reset_email', 'pending_referral_email', 'referral_code_sent', 'referral_code_intent']);
        $request->session()->put('public_referrer_id', $id);
        $request->session()->regenerate();

        return redirect()->route('refer-earn')->with('success', 'Your personal invite link is ready to share.');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string', 'max:255']]);
        $referrer = DB::table('public_referrers')->where('email', strtolower($data['email']))->first();
        if (!$referrer || $referrer->linked_user_id || !$referrer->password || !Hash::check($data['password'], $referrer->password)) {
            throw ValidationException::withMessages(['email' => 'The sign-in details do not match a public referral profile.']);
        }

        $request->session()->forget(['verified_referral_email', 'password_reset_email', 'pending_referral_email', 'referral_code_intent']);
        $request->session()->put('public_referrer_id', $referrer->id);
        $request->session()->regenerate();
        return redirect()->route('refer-earn');
    }

    public function resetPassword(Request $request)
    {
        $email = $request->session()->get('password_reset_email');
        abort_unless($email, 403);
        $data = $request->validate([
            'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::min(8)->max(72)->mixedCase()->numbers()->symbols()],
        ]);
        $referrer = DB::table('public_referrers')->where('email', $email)->whereNull('linked_user_id')->first();
        abort_unless($referrer, 404);
        DB::table('public_referrers')->where('id', $referrer->id)->update([
            'password' => Hash::make($data['password']), 'updated_at' => now(),
        ]);
        $request->session()->forget(['password_reset_email', 'verified_referral_email', 'pending_referral_email', 'referral_code_intent']);
        $request->session()->put('public_referrer_id', $referrer->id);
        $request->session()->regenerate();
        return redirect()->route('refer-earn')->with('success', 'Password updated. Your referral dashboard is ready.');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('public_referrer_id');
        $request->session()->regenerate();
        return redirect()->route('refer-earn')->with('success', 'You have signed out of your referral profile.');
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
