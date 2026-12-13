<?php

namespace App\Http\Controllers;

use App\Models\AcademicClass;
use App\Models\User;
use App\Services\SignupVerification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    public function create(Request $request, ?string $accountRole = null)
    {
        if ($accountRole !== null) {
            return redirect()->route('register', ['role' => $accountRole]);
        }

        $role = $request->old('role', $request->query('role'));

        return view('auth.register', [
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
            : back()->withInput($request->only('name', 'email', 'role', 'preferred_class_id'))->with('success', $message);
    }

    public function store(Request $request, ?string $accountRole = null)
    {
        $role = $accountRole ?? $request->input('role');
        $data = $request->validate([
            'role' => $accountRole === null ? ['required', 'in:student,teacher'] : ['exclude'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'email_code' => ['required', 'string', 'digits:6'],
            'password' => ['required', 'string', 'max:72', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
            'preferred_class_id' => [Rule::excludeIf($role !== 'student'), 'required', 'integer',
                Rule::exists(AcademicClass::class, 'id')->where('is_active', true)],
        ], [], [
            'preferred_class_id' => 'class',
        ]);

        app(SignupVerification::class)->consume($data['email'], $data['email_code']);
        $user = new User(Arr::only($data, ['name', 'email', 'password']));
        $user->email_verified_at = now();
        $user->role = $role;
        $user->preferred_class_id = $data['preferred_class_id'] ?? null;

        try {
            $user->save();
        } catch (UniqueConstraintViolationException $exception) {
            if (!User::where('email', $data['email'])->exists()) {
                throw $exception;
            }

            throw ValidationException::withMessages(['email' => __('validation.unique', ['attribute' => 'email'])]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($role.'.dashboard');
    }
}
