<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        $accounts = $accounts->orderBy('name')->orderBy('id')
            ->paginate(25, ['id', 'name', 'email', 'board', 'preferred_class_id', 'created_at']);
        $teacherClasses = collect();
        if ($role === 'student') {
            $accounts->getCollection()->load('preferredClass:id,name');
        } elseif ($accounts->isNotEmpty()) {
            $teacherClasses = $this->classesByTeacher($accounts->getCollection()->modelKeys());
        }
        if ($search !== '') {
            $accounts->appends(['q' => $search]);
        }

        return response()->view('admin.account-directory', compact('accounts', 'role', 'search', 'teacherClasses'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function classesByTeacher(array $ids)
    {
        $offerings = DB::table('demo_videos')->whereIn('user_id', $ids)
            ->select('user_id', 'class_subject_id')
            ->unionAll(DB::table('demo_videos as d')
                ->join('demo_video_class_subject as extra', 'extra.demo_video_id', '=', 'd.id')
                ->whereIn('d.user_id', $ids)->select('d.user_id', 'extra.class_subject_id'))
            ->unionAll(DB::table('notes')->whereIn('user_id', $ids)->select('user_id', 'class_subject_id'))
            ->unionAll(DB::table('live_classes')->whereIn('teacher_id', $ids)
                ->whereNull('cancelled_at')->select('teacher_id', 'class_subject_id'));

        return DB::query()->fromSub($offerings, 'o')
            ->join('tbl_class_subjects as s', 's.id', '=', 'o.class_subject_id')
            ->join('tbl_classes as c', 'c.id', '=', 's.class_id')
            ->distinct()->orderBy('c.grade_number')->orderBy('c.name')
            ->get(['o.user_id', 'c.name', 'c.grade_number'])
            ->groupBy('user_id')->map(fn ($rows) => $rows->pluck('name')->join(', '));
    }
}
