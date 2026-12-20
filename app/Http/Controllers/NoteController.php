<?php

namespace App\Http\Controllers;

use App\Models\ClassSubject;
use App\Models\ClassChat;
use App\Models\DemoVideo;
use App\Models\DemoVideoSubscription;
use App\Models\LiveClass;
use App\Models\Note;
use App\Models\NoteFolder;
use App\Models\PortalNotification;
use App\Models\StudentCurriculumRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;
use Throwable;

class NoteController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user->role === 'teacher' && $request->routeIs('teacher.dashboard') && $request->filled('folder_id')) {
            return redirect()->to(route('teacher.notes.index', $request->only('folder_id', 'q')).'#file-manager');
        }
        $search = $request->query('q');
        $search = is_string($search)
            ? mb_substr(trim($search), 0, 150)
            : '';

        $query = Note::with('uploader:id,name,role', 'folder:id,name', 'classSubject.academicClass', 'classSubject.subject')
            ->when($user->role === 'admin', fn ($query) => $query->byPortalStaff())
            ->when($user->role === 'student', fn ($query) => $query->forStudentClass($user))
            ->when($user->role === 'teacher', fn ($query) => $query->where('user_id', $user->id));

        $folders = collect();
        $selectedFolderId = null;
        if ($user->role === 'teacher') {
            $folders = NoteFolder::where('user_id', $user->id)->withCount('notes')->orderBy('name')->get();
            $selectedFolderId = $request->integer('folder_id') ?: null;
            if ($selectedFolderId !== null) {
                $query->where('folder_id', $selectedFolderId);
            }
        }

        $uploadCount = null;
        if ($search !== '') {
            if ($user->role === 'teacher') {
                $uploadCount = $query->count();
            }

            $pattern = strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $query->whereRaw("LOWER(title) LIKE LOWER(?) ESCAPE '!'", ['%'.$pattern.'%']);
        }

        $notes = $query->latest('id')->paginate(20)->appends($request->only('q', 'folder_id'));
        $uploadCount ??= $notes->total();

        if ($search !== '') {
            $notes->appends(['q' => $search]);
        }

        $view = $user->role === 'teacher'
            ? ($request->routeIs('teacher.notes.index') ? 'teacher.notes.index' : 'teacher.dashboard')
            : 'notes.index';

        $data = compact('notes', 'user', 'search', 'uploadCount', 'folders', 'selectedFolderId');

        if ($user->role === 'teacher') {
            $data['classes'] = ClassSubject::uploadOptions();
            $data['studentCount'] = User::where('role', 'student')->count();
        }

        if ($user->role === 'admin') {
            $data['classes'] = ClassSubject::uploadOptions();
        }

        if ($user->role === 'teacher' && $request->routeIs('teacher.dashboard')) {
            $data['recentRequests'] = StudentCurriculumRequest::forTeachers()
                ->where('status', '!=', 'fulfilled')->limit(3)->get();
            $availableDemos = DemoVideo::where('user_id', $user->id)->withAvailableMedia();
            $approvedDemoIds = (clone $availableDemos)->approved()->select('demo_videos.id');
            $data['chatGroups'] = ClassChat::accessibleGroups($user)->whereIn('videos.id', $approvedDemoIds->toBase())
                ->orderBy('grade_number')->orderBy('class_id')->limit(5)->get();
            $data['hasApprovedTeachingDemo'] = (clone $availableDemos)->approvedWithFee()->exists();
            $data['now'] = now();
            $data['sessions'] = LiveClass::where('teacher_id', $user->id)
                ->forPublishedDemosOrLegacy($availableDemos)
                ->scheduled($data['now'])
                ->with('classSubject.academicClass', 'classSubject.subject')
                ->withCount('students', 'demoSubscribers')
                ->orderBy('starts_at')->orderBy('id')
                ->limit(3)
                ->get();
            if ($data['hasApprovedTeachingDemo']) {
                $data['subscriptions'] = DemoVideoSubscription::active()
                    ->whereIn('demo_video_id', (clone $approvedDemoIds)->whereNotNull('monthly_teaching_fee'))
                    ->with('demoVideo:id,title', 'student:id,name,email')
                    ->latest('id')
                    ->simplePaginate(15, ['*'], 'subscriptions_page')
                    ->appends($request->only('q', 'page'))
                    ->fragment('video-subscriptions-heading');
                $notes->appends($request->only('subscriptions_page'));
            }
            $data['recentDemoVideos'] = (clone $availableDemos)
                ->notRejected()
                ->with('classSubject.academicClass', 'classSubject.subject')
                ->latest('id')
                ->limit(3)->get();
            $data['reviewNotices'] = $availableDemos->where('review_status', DemoVideo::REJECTED)
                ->latest('updated_at')->latest('id')->limit(3)->get(['id', 'title', 'review_message']);
        }

        return view($view, $data);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'class_id' => ['required', 'integer'],
            'class_subject_id' => ['required', 'integer'],
            'topic' => ['required', 'string', 'max:150'],
            'note' => ['required', File::types(['pdf'])->max('10mb')],
            'folder_id' => ['nullable', 'integer'],
        ]);

        if (!empty($data['folder_id'])) {
            abort_unless(NoteFolder::where('user_id', $request->user()->id)->whereKey($data['folder_id'])->exists(), 404);
        }

        $classSubject = ClassSubject::forUpload($data['class_id'], $data['class_subject_id']);

        $path = $data['note']->store('notes', 'local');
        abort_if($path === false, 500, 'Unable to store the note.');

        try {
            Note::create([
                'user_id' => $request->user()->id,
                'folder_id' => $data['folder_id'] ?? null,
                'title' => $data['title'],
                'class_subject_id' => $classSubject->id,
                'topic' => $data['topic'],
                'file_path' => $path,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return back()->with('success', 'Note uploaded and available to students.');
    }

    public function createFolder(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $name = trim($data['name']);
        abort_if($name === '', 422, 'Enter a folder name.');
        NoteFolder::firstOrCreate(['user_id' => $request->user()->id, 'name' => $name]);

        return back()->with('success', 'Folder created.');
    }

    public function storeForAdmin(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'class_id' => ['required', 'integer'],
            'class_subject_id' => ['required', 'integer'],
            'topic' => ['required', 'string', 'max:150'],
            'note' => ['required', File::types(['pdf'])->max('10mb')],
        ]);

        $classSubject = ClassSubject::forUpload($data['class_id'], $data['class_subject_id']);
        $path = $data['note']->store('notes', 'local');
        abort_if($path === false, 500, 'Unable to store the note.');

        try {
            Note::create([
                'user_id' => $request->user()->id,
                'title' => $data['title'],
                'class_subject_id' => $classSubject->id,
                'topic' => $data['topic'],
                'file_path' => $path,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return back()->with('success', 'Note uploaded by admin and made available to students.');
    }

    public function preview(Request $request, Note $note)
    {
        $disk = $this->noteDisk($request, $note);

        return response()->file($disk->path($note->file_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=note-{$note->id}.pdf",
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function download(Request $request, Note $note)
    {
        return $this->noteDisk($request, $note)->download($note->file_path, "note-{$note->id}.pdf", [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function noteDisk(Request $request, Note $note)
    {
        $user = $request->user();
        abort_if($user->role === 'teacher' && $note->user_id !== $user->id, 403);
        abort_if($user->role === 'student' && !Note::forStudentClass($user)->whereKey($note->id)->exists(), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($note->file_path), 404);

        return $disk;
    }
}
