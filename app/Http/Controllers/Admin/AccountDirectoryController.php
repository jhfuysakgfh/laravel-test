<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AccountDirectoryController extends Controller
{
    public function __invoke(Request $request, string $role)
    {
        $value = $request->query('q');
        $search = is_string($value) ? mb_substr(trim($value), 0, 150) : '';
        $accounts = User::where('role', $role);

        if ($search !== '') {
            $pattern = '%'.strtr(mb_strtolower($search), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $accounts->where(fn (Builder $query) => $query
                ->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '!'", [$pattern]));
        }

        $accounts = $accounts->orderBy('name')->orderBy('id')->paginate(25, ['id', 'name', 'email', 'created_at']);
        if ($search !== '') {
            $accounts->appends(['q' => $search]);
        }

        return response()->view('admin.account-directory', compact('accounts', 'role', 'search'))
            ->header('Cache-Control', 'private, no-store');
    }
}
