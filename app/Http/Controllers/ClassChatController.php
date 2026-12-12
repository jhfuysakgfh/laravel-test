<?php

namespace App\Http\Controllers;

use App\Models\ClassChat;
use App\Models\ClassChatMessage;
use App\Models\LiveClass;
use App\Models\User;
use App\Services\ContactSharing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClassChatController extends Controller
{
    public function __construct(private ContactSharing $contactSharing) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $groups = $this->groups($user);

        return view('class-chats.index', compact('user', 'groups'));
    }

    public function show(Request $request, int $teacher, int $class)
    {
        $user = $request->user();
        $group = $this->group($user, $teacher, $class);
        $groups = $this->groups($user);
        $chat = ClassChat::where(['teacher_id' => $teacher, 'class_id' => $class])->first();
        $history = $chat?->messages()->with('author:id,name,role')->latest('id')->cursorPaginate(40, ['*'], 'history');
        $messages = $history?->getCollection()->reverse()->map(fn ($message) => $this->messageData($message, $user)) ?? collect();
        return response()->view('class-chats.index', compact('user', 'groups', 'group', 'history', 'messages'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function updates(Request $request, int $teacher, int $class)
    {
        $user = $request->user();
        $this->group($user, $teacher, $class);
        $after = $request->validate(['after' => ['required', 'integer', 'min:0']])['after'];
        $chat = ClassChat::where(['teacher_id' => $teacher, 'class_id' => $class])->first();
        $messages = $chat?->messages()->with('author:id,name,role')->where('id', '>', $after)->orderBy('id')->limit(100)->get();

        return response()->json([
            'messages' => $messages?->map(fn ($message) => $this->messageData($message, $user)) ?? [],
        ], 200, ['Cache-Control' => 'private, no-store']);
    }

    public function store(Request $request, int $teacher, int $class)
    {
        $user = $request->user();
        $this->group($user, $teacher, $class);
        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'image' => ['prohibited'],
            'document' => ['prohibited'],
        ], [
            'image.prohibited' => 'Attachments are disabled in class chat.',
            'document.prohibited' => 'Attachments are disabled in class chat.',
        ]);
        if ($this->contactSharing->detect($data['message']) !== null) {
            throw ValidationException::withMessages(['message' => 'Remove phone numbers, contact details, and external links before sending.']);
        }

        $chat = ClassChat::firstOrCreate(['teacher_id' => $teacher, 'class_id' => $class]);
        DB::transaction(function () use ($chat, $user, $data) {
            $lockedChat = ClassChat::whereKey($chat->id)->lockForUpdate()->firstOrFail();
            $lockedChat->messages()->create(['author_id' => $user->id, 'body' => $data['message']]);
        });

        return $request->expectsJson() ? response()->noContent(201)
            : redirect()->route($user->role.'.class-chats.show', [$teacher, $class]);
    }

    private function groups(User $user)
    {
        return ClassChat::accessibleGroups($user)->orderBy('grade_number')->orderBy('class_id')
            ->orderBy('teacher_name')->orderBy('teacher_id')->get();
    }

    private function group(User $user, int $teacher, int $class): object
    {
        $group = ClassChat::accessibleGroups($user)->where('teachers.id', $teacher)->where('classes.id', $class)->first();
        abort_unless($group, 404);

        return $group;
    }

    private function messageData(ClassChatMessage $message, User $user): array
    {
        $date = $message->created_at->timezone(LiveClass::SCHEDULE_TIMEZONE);

        return [
            'id' => $message->id,
            'author' => $this->contactSharing->detect($message->author->name) === null
                ? $message->author->name : ($message->author->role === 'teacher' ? 'Teacher' : 'Student'),
            'isTeacher' => $message->author->role === 'teacher',
            'mine' => (int) $message->author_id === $user->id,
            'body' => $this->contactSharing->detect($message->body) !== null
                ? 'Message hidden because it contains contact information or an external link.'
                : ($message->body !== '' ? $message->body : 'Attachment unavailable in class chat.'),
            'timestamp' => $date->toIso8601String(),
            'time' => $date->format('d M, g:i a').' IST',
        ];
    }
}
