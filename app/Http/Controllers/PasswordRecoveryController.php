<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class PasswordRecoveryController extends Controller
{
    private const RECOVERY_ROLES = ['student', 'teacher'];

    public function requestForm(Request $request)
    {
        $role = $request->query('role');
        if ($role === 'admin') {
            return redirect()->route('admin.login');
        }

        $loginRoute = in_array($role, self::RECOVERY_ROLES, true) ? $role.'.login' : 'student.login';

        return view('auth.password-recovery', ['loginRoute' => $loginRoute, 'token' => null]);
    }

    public function sendLink(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email', 'max:255']]);

        Password::sendResetLink($credentials + ['role' => self::RECOVERY_ROLES]);

        return back()->with('success', 'If an account matches that email, you will receive a password reset link.');
    }

    public function resetForm(Request $request, string $token)
    {
        $email = $request->query('email');

        return response()->view('auth.password-recovery', [
            'email' => is_string($email) ? $email : '',
            'token' => $token,
        ])->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'private, no-store');
    }

    public function reset(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'token' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:72', 'confirmed', PasswordRule::min(8)->mixedCase()->numbers()->symbols()],
        ]);

        [$status, $user] = DB::transaction(function () use ($credentials) {
            $user = User::where('email', $credentials['email'])->lockForUpdate()->first();

            $status = Password::reset($credentials + ['role' => self::RECOVERY_ROLES], static function (User $account, string $password): void {
                $account->forceFill(['password' => $password]);
                $account->setRememberToken(Str::random(60));
                $account->save();
                $account->tokens()->delete();
            });

            return [$status, $user];
        }, attempts: 3);

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'This password reset link is invalid or has expired.']);
        }

        event(new PasswordReset($user));

        return redirect()->route($user->role.'.login')->with('success', 'Your password has been reset.');
    }
}
