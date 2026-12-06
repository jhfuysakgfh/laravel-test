<?php

namespace App\Http\Controllers;

use App\Models\ClassChat;
use App\Models\ClassChatMessage;
use App\Models\LiveClass;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class ClassChatController extends Controller
{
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
            'message' => ['required_without_all:image,document', 'nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'prohibits:document', File::types(['jpg', 'jpeg', 'png', 'webp'])->max(10 * 1024)],
            'document' => ['nullable', 'extensions:pdf,docx,xlsx,pptx,txt', File::types(['pdf', 'docx', 'xlsx', 'pptx', 'txt'])->max(20 * 1024)],
        ], [
            'message.required_without_all' => 'Write a message or attach a file.',
            'image.prohibits' => 'Attach one file per message.',
            'image.mimes' => 'Choose a JPEG, PNG, or WebP image.',
            'image.max' => 'Choose an image no larger than 10 MB.',
            'document.mimes' => 'Choose a PDF, DOCX, XLSX, PPTX, or TXT document.',
            'document.extensions' => 'Choose a PDF, DOCX, XLSX, PPTX, or TXT document.',
            'document.max' => 'Choose a document no larger than 20 MB.',
        ]);
        $document = $data['document'] ?? null;
        $attachment = $document ?? $data['image'] ?? null;
        $path = $attachment?->store($document ? 'class-chat-documents' : 'class-chat-images', ['disk' => 'local', 'visibility' => 'private']);
        abort_if($path === false, 500, 'Unable to save the chat attachment.');

        try {
            $chat = ClassChat::firstOrCreate(['teacher_id' => $teacher, 'class_id' => $class]);
            DB::transaction(function () use ($chat, $user, $data, $document, $path) {
                $lockedChat = ClassChat::whereKey($chat->id)->lockForUpdate()->firstOrFail();
                $lockedChat->messages()->create([
                    'author_id' => $user->id,
                    'body' => $data['message'] ?? '',
                    'image_path' => $document ? null : $path,
                    'document_path' => $document ? $path : null,
                    'document_name' => $document ? $this->documentName($document->getClientOriginalName()) : null,
                ]);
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

    public function image(Request $request, ClassChatMessage $message): BinaryFileResponse
    {
        $this->authorizeAttachment($request->user(), $message);

        $disk = Storage::disk('local');
        abort_unless($message->image_path && $disk->exists($message->image_path), 404);
        $mime = $disk->mimeType($message->image_path);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return new BinaryFileResponse($disk->path($message->image_path), headers: [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], public: false);
    }

    public function document(Request $request, ClassChatMessage $message)
    {
        $this->authorizeAttachment($request->user(), $message);
        $disk = Storage::disk('local');
        abort_unless($message->document_path && $disk->exists($message->document_path), 404);

        return $disk->download($message->document_path, $message->document_name, [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function authorizeAttachment(User $user, ClassChatMessage $message): void
    {
        $chat = $message->classChat;
        abort_unless($chat, 404);
        $this->group($user, $chat->teacher_id, $chat->class_id);
    }

    private function documentName(string $original): string
    {
        $name = preg_replace('/\p{C}/u', '', str_replace(['/', '\\'], '', $original)) ?: 'Document';
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $stem = Str::substr(pathinfo($name, PATHINFO_FILENAME), 0, 150);

        return ($stem ?: 'Document').($extension ? '.'.$extension : '');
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
            'author' => $message->author->name,
            'isTeacher' => $message->author->role === 'teacher',
            'mine' => (int) $message->author_id === $user->id,
            'body' => $message->body,
            'image' => $message->image_path ? route($user->role.'.class-chats.image', $message) : null,
            'document' => $message->document_path
                ? ['url' => route($user->role.'.class-chats.document', $message), 'name' => $message->document_name]
                : null,
            'timestamp' => $date->toIso8601String(),
            'time' => $date->format('d M, g:i a').' IST',
        ];
    }
}
