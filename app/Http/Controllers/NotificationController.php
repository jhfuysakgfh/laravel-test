<?php

namespace App\Http\Controllers;

use App\Models\AcademicClass;
use App\Models\PortalNotification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $unread = $request->boolean('unread');
        $items = PortalNotification::forUser($user)
            ->when($unread, fn ($query) => $query->whereNull('read_at'))
            ->latest('id')->simplePaginate(15)->withQueryString();
        $classes = $user->role === 'admin'
            ? AcademicClass::where('is_active', true)->orderBy('grade_number')->get() : [];

        return view('notifications', compact('user', 'items', 'classes', 'unread'));
    }

    public function update(Request $request, int $id)
    {
        $item = PortalNotification::forUser($request->user())->findOrFail($id);
        $request->validate(['read' => 'required|boolean']);
        $item->read_at = $request->boolean('read') ? now() : null;
        $item->save();

        return back();
    }

    public function readAll(Request $request)
    {
        PortalNotification::forUser($request->user())->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }

    public function destroy(Request $request, int $id)
    {
        PortalNotification::forUser($request->user())->findOrFail($id)->delete();

        return back()->with('success', 'Notification deleted.');
    }

    public function announce(Request $request)
    {
        $data = $request->validate([
            'audience' => 'required|in:all,teacher,student,class',
            'class_id' => ['exclude_unless:audience,class', 'required', 'integer', Rule::exists('tbl_classes', 'id')->where('is_active', true)],
            'title' => 'required|string|max:120',
            'body' => 'required|string|max:1500',
        ]);
        $users = match ($data['audience']) {
            'all' => User::whereIn('role', ['student', 'teacher']),
            'class' => User::where('role', 'student')->where('preferred_class_id', $data['class_id']),
            default => User::where('role', $data['audience']),
        };
        $count = DB::transaction(fn () => PortalNotification::deliver($users, $data['title'], $data['body']));

        return back()->with('success', "Announcement delivered to $count accounts.");
    }
}
