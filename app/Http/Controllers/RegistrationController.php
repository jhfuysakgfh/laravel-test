<?php

namespace App\Http\Controllers;

use App\Models\AcademicClass;
use App\Models\Board;
use App\Models\User;
use App\Services\SignupVerification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    private function startDateRange(): array
    {
        $today = today('Asia/Kolkata');

        return [$today->toDateString(), $today->addMonthNoOverflow()->toDateString()];
    }

    public function create(Request $request, ?string $accountRole = null)
    {
        if ($accountRole !== null) {
            return redirect()->route('register', ['role' => $accountRole]);
        }

        $role = $request->old('role', $request->query('role'));
        if ($request->query('ref')) {
            $request->session()->put('referral_code', strtoupper((string) $request->query('ref')));
        }

        return view('auth.register', [
            'boards' => Board::signupOptions(),
            'startDates' => $this->startDateRange(),
            'role' => $role === 'teacher' ? 'teacher' : 'student',
            'classes' => AcademicClass::with('board')->where('is_active', true)->orderBy('grade_number')->orderBy('id')->get(),
        ]);
    }

    public function sendCode(Request $request, SignupVerification $verification)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255', 'unique:users,email']]);
        $verification->send($data['email']);
        $message = 'Check your inbox for a six-digit code. It expires in 10 minutes.';

        return $request->expectsJson() || $request->is('api/*')
            ? response()->json(['message' => $message])
            : back()->withInput($request->only('name', 'email', 'role', 'preferred_class_id', 'board', 'teacher_terms', 'class_start_date'))->with('success', $message);
    }

    public function store(Request $request, ?string $accountRole = null)
    {
        $role = $accountRole ?? $request->input('role');
        [$first, $last] = $this->startDateRange();
        $data = $request->validate([
            'role' => $accountRole === null ? ['required', 'in:student,teacher'] : ['exclude'],
            'name' => ['required', 'string', 'max:255'],
            'board' => ['required', 'string', Rule::in(Board::signupOptions())],
            'teacher_terms' => [Rule::excludeIf($role !== 'teacher'), 'accepted'],
            'class_start_date' => [Rule::excludeIf($role !== 'teacher'), 'bail', 'required',
                'date_format:Y-m-d', "after_or_equal:$first", "before_or_equal:$last"],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'email_code' => ['required', 'string', 'digits:6'],
            'password' => ['required', 'string', 'max:72', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
            'preferred_class_id' => [Rule::excludeIf($role !== 'student'), 'required', 'integer',
                Rule::exists(AcademicClass::class, 'id')->where('is_active', true)],
        ], [
            'teacher_terms.accepted' => 'Please agree to teach each subscribing student for at least one month.',
        ], [
            'preferred_class_id' => 'class',
        ]);

        app(SignupVerification::class)->consume($data['email'], $data['email_code']);
        $user = new User(Arr::only($data, ['name', 'email', 'password']));
        $user->email_verified_at = now();
        $user->role = $role;
        $user->board = $data['board'];
        $user->class_start_date = $data['class_start_date'] ?? null;
        $user->teacher_terms_accepted_at = $role === 'teacher' ? now() : null;
        $user->preferred_class_id = $data['preferred_class_id'] ?? null;

        if ($role === 'student') {
            $referralCode = $request->session()->get('referral_code');
            $referrer = User::whereIn('role', ['student', 'teacher'])->where('referral_code', $referralCode)->first();
            $publicReferrer = DB::table('public_referrers')->where('referral_code', $referralCode)->first();
            if ($referrer && $referrer->email !== $data['email']) {
                $user->referred_by = $referrer->id;
            } elseif ($publicReferrer && strtolower($publicReferrer->email) !== strtolower($data['email'])) {
                if ($publicReferrer->linked_user_id) {
                    $user->referred_by = $publicReferrer->linked_user_id;
                } else {
                    $user->referred_by_public_referrer_id = $publicReferrer->id;
                }
            }
        }
        do {
            $user->referral_code = Str::upper(Str::random(10));
        } while (User::where('referral_code', $user->referral_code)->exists()
            || DB::table('public_referrers')->where('referral_code', $user->referral_code)->exists());

        try {
            DB::transaction(function () use ($user) {
                $user->save();
                if ($user->referred_by || $user->referred_by_public_referrer_id) {
                    DB::table('referral_rewards')->insert([
                        'referrer_id' => $user->referred_by, 'public_referrer_id' => $user->referred_by_public_referrer_id,
                        'referred_student_id' => $user->id,
                        'points' => 100, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (!User::where('email', $data['email'])->exists()) {
                throw $exception;
            }

            throw ValidationException::withMessages(['email' => __('validation.unique', ['attribute' => 'email'])]);
        }

        Auth::login($user);
        $request->session()->forget('referral_code');
        $request->session()->regenerate();

        return redirect()->route($role.'.dashboard');
    }
}
