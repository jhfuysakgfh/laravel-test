<?php

namespace App\Http\Controllers;

use App\Models\AcademicClass;
use App\Models\ClassSubject;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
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
            'classSubjects' => ClassSubject::uploadOptions(),
            'subjects' => Subject::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, ?string $accountRole = null)
    {
        $role = $accountRole ?? $request->input('role');
        $data = $request->validate([
            'role' => $accountRole === null ? ['required', 'in:student,teacher'] : ['exclude'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed'],
            'preferred_class_id' => [Rule::excludeIf($role !== 'student'), 'required', 'integer',
                Rule::exists(AcademicClass::class, 'id')->where('is_active', true)],
            'preferred_class_subject_id' => [Rule::excludeIf($role !== 'student'), 'nullable', 'integer'],
            'teaching_subject_id' => [Rule::excludeIf($role !== 'teacher'), 'nullable', 'integer',
                Rule::exists(Subject::class, 'id')->where('is_active', true)],
        ], [], [
            'preferred_class_id' => 'class',
            'preferred_class_subject_id' => 'subject',
            'teaching_subject_id' => 'teaching subject',
        ]);

        $user = new User(Arr::only($data, ['name', 'email', 'password']));
        $user->role = $role;
        $user->preferred_class_id = $data['preferred_class_id'] ?? null;
        $user->preferred_class_subject_id = $data['preferred_class_subject_id'] ?? null;
        $user->teaching_subject_id = $data['teaching_subject_id'] ?? null;

        if ($user->preferred_class_subject_id !== null && !ClassSubject::available()
            ->where('class_id', $user->preferred_class_id)->whereKey($user->preferred_class_subject_id)->exists()) {
            throw ValidationException::withMessages(['preferred_class_subject_id' => 'Choose a subject offered for your selected class.']);
        }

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
