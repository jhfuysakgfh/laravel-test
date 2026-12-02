<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    private const ROLES = ['teacher', 'student'];

    public function create(Request $request)
    {
        $role = $request->old('role', $request->query('role'));
        $role = in_array($role, self::ROLES, true) ? $role : null;

        return view('admin.accounts.create', ['role' => $role, 'roles' => self::ROLES]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'role' => ['required', 'string', Rule::in(self::ROLES)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed'],
        ]);

        $role = $data['role'];
        unset($data['role']);
        $account = new User($data);
        $account->role = $role;
        $account->save();

        return redirect()->route('admin.accounts.create', ['role' => $role])
            ->with('success', ucfirst($role).' account created.');
    }
}
