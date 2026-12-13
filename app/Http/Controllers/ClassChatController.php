<?php

namespace App\Http\Controllers;

use App\Models\ClassChat;
use App\Models\ClassChatMessage;
use App\Models\LiveClass;
use App\Models\User;
use App\Services\ContactSharing;
use App\Services\ChatAttachmentScanner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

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
        $messages = $history?->getCollection()->reverse()->map(fn ($message) => $this->messageData($message, $user, $teacher, $class)) ?? collect();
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
            'messages' => $messages?->map(fn ($message) => $this->messageData($message, $user, $teacher, $class)) ?? [],
        ], 200, ['Cache-Control' => 'private, no-store']);
    }

    public function store(Request $request, int $teacher, int $class, ChatAttachmentScanner $scanner)
    {
        $user = $request->user();
        $this->group($user, $teacher, $class);
        $data = $request->validate([
            'message' => ['required_without_all:image,document', 'nullable', 'string', 'max:2000'],
            'image' => ['prohibits:document', 'nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'dimensions:min_width=1,min_height=1'],
            'document' => ['prohibits:image', 'nullable', 'file', 'mimetypes:text/plain', 'max:256'],
        ], [
            'image.prohibits' => 'Attach one file per message.',
            'document.prohibits' => 'Attach one file per message.',
        ]);
        $body = $data['message'] ?? '';
        if ($this->contactSharing->detect($body) !== null) {
            throw ValidationException::withMessages(['message' => 'Remove phone numbers, contact details, and external links before sending.']);
        }

        $path = null;
        $field = isset($data['image']) ? 'image' : 'document';
        $file = $data[$field] ?? null;
        if ($file) {
            if ($field === 'document') {
                $scanner->checkDocument($file);
            }
            $this->group($user, $teacher, $class);
            $extension = match ($file->getMimeType()) {
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                'text/plain' => 'txt',
            };
            $path = $file->storeAs('scanned-class-chat', Str::uuid().'.'.$extension, 'local');
            if ($path === false) {
                throw ValidationException::withMessages([$field => 'The attachment could not be saved.']);
            }
        }

        try {
            DB::transaction(function () use ($teacher, $class, $user, $body, $path) {
                $chat = ClassChat::firstOrCreate(['teacher_id' => $teacher, 'class_id' => $class]);
                $lockedChat = ClassChat::whereKey($chat->id)->lockForUpdate()->firstOrFail();
                $lockedChat->messages()->create(['author_id' => $user->id, 'body' => $body, 'document_path' => $path]);
            });
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return $request->expectsJson() ? response()->noContent(201)
            : redirect()->route($user->role.'.class-chats.show', [$teacher, $class]);
    }

    public function download(Request $request, int $teacher, int $class, int $message)
    {
        $this->group($request->user(), $teacher, $class);
        $chat = ClassChat::where(['teacher_id' => $teacher, 'class_id' => $class])->firstOrFail();
        $path = $this->attachmentPath($chat->messages()->findOrFail($message));
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        if ($request->boolean('preview') && in_array(pathinfo($path, PATHINFO_EXTENSION), ['jpg', 'png', 'webp'], true)) {
            return $disk->response($path, null, [
                'Content-Type' => str_ends_with($path, '.jpg') ? 'image/jpeg' : 'image/'.pathinfo($path, PATHINFO_EXTENSION),
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
                'Content-Security-Policy' => "default-src 'none'; sandbox",
            ]);
        }

        return $disk->download($path, 'chat-attachment.'.pathinfo($path, PATHINFO_EXTENSION), [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function attachmentPath(ClassChatMessage $message): ?string
    {
        $path = $message->document_path;

        return $path && preg_match('~\Ascanned-class-chat/[a-f0-9-]{36}\.(?:jpg|png|webp|txt)\z~', $path) ? $path : null;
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

    private function messageData(ClassChatMessage $message, User $user, int $teacher, int $class): array
    {
        $date = $message->created_at->timezone(LiveClass::SCHEDULE_TIMEZONE);
        $path = $this->attachmentPath($message);
        $hasAttachment = $path !== null;

        return [
            'id' => $message->id,
            'author' => $this->contactSharing->detect($message->author->name) === null
                ? $message->author->name : ($message->author->role === 'teacher' ? 'Teacher' : 'Student'),
            'isTeacher' => $message->author->role === 'teacher',
            'mine' => (int) $message->author_id === $user->id,
            'body' => $this->contactSharing->detect($message->body) !== null
                ? 'Message hidden because it contains contact information or an external link.'
                : ($message->body !== '' || $hasAttachment ? $message->body : 'Attachment unavailable in class chat.'),
            'isImage' => $hasAttachment && ! str_ends_with($path, '.txt'),
            'attachmentUrl' => $hasAttachment ? route($user->role.'.class-chats.attachments.download', [$teacher, $class, $message->id]) : null,
            'timestamp' => $date->toIso8601String(),
            'time' => $date->format('d M, g:i a').' IST',
        ];
    }
}
