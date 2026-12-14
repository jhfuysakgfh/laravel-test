<?php

namespace App\Http\Controllers;

use App\Services\PortalAlerts;
use App\Services\CurriculumFulfilment;
use App\Models\StudentCurriculumRequest;
use App\Jobs\EncodeDemoVideoStream;
use App\Jobs\ReviewDemoVideo;
use App\Models\ClassSubject;
use App\Models\DemoVideo;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class DemoVideoController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user->role === 'student') {
            return $this->studentCatalog($request);
        }

        $reviewStatus = $request->query('review_status');
        if (!is_string($reviewStatus) || $reviewStatus === DemoVideo::REJECTED || !isset(DemoVideo::REVIEW_LABELS[$reviewStatus])) {
            $reviewStatus = null;
        }
        $videos = DemoVideo::with('uploader:id,name,class_start_date', 'classSubject.academicClass', 'classSubject.subject')
            ->where('user_id', $user->id)->notRejected()
            ->when($reviewStatus, fn ($query, $status) => $query->where('review_status', $status))
            ->latest('id')
            ->paginate(12);

        if ($reviewStatus !== null) {
            $videos->appends(['review_status' => $reviewStatus]);
        }

        $classes = ClassSubject::uploadOptions();
        $videos->appends($request->only('reviews_page'));
        $rejectedVideos = DemoVideo::rejectedForTeacher($user->id);
        $reviewNotices = (clone $rejectedVideos)->latest('updated_at')->latest('id')
            ->simplePaginate(10, ['id', 'title', 'review_message'], 'reviews_page')
            ->appends($request->only('review_status', 'page'))
            ->fragment('demo-review-notices');
        $retryId = filter_var($request->query('retry'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $retryVideo = $retryId !== false ? $rejectedVideos->with('classSubject', 'additionalClassSubjects')->find($retryId) : null;

        $targetRequest = StudentCurriculumRequest::forTeachers()->where('status', '!=', 'fulfilled')
            ->find($request->integer('curriculum_request_id'));

        return view('demo-videos.index', compact('user', 'videos', 'classes', 'reviewStatus', 'reviewNotices', 'retryVideo', 'targetRequest'));
    }

    private function studentCatalog(Request $request)
    {
        $user = $request->user();
        $subscribedOnly = $request->query('filter') === 'subscribed';
        $classId = filter_var($request->query('class_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $search = $request->query('q');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $filters = array_filter([
            'filter' => $subscribedOnly ? 'subscribed' : null,
            'class_id' => $classId,
            'q' => $search,
        ], fn ($value) => filled($value));

        $available = DemoVideo::approved()->forStudentClass($user)->when($subscribedOnly,
            fn ($videos) => $videos->whereHas('subscriptions', fn ($subscriptions) => $subscriptions->where('student_id', $user->id)))
            ->withAvailableMedia();

        $videos = $available->with('uploader:id,name,class_start_date', 'classSubject.academicClass', 'classSubject.subject', 'additionalClassSubjects.academicClass')
            ->withSubscriptionStatus($user->id)
            ->when($classId, fn ($videos) => $videos->where(fn ($matches) => $matches
                ->whereHas('classSubject', fn ($subject) => $subject->where('class_id', $classId))
                ->orWhereHas('additionalClassSubjects', fn ($subject) => $subject->where('class_id', $classId))));
        if ($search !== '') {
            $pattern = '%'.mb_strtolower(strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_'])).'%';
            $videos->where(fn ($matches) => $matches
                ->whereRaw("LOWER(title) LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("LOWER(topic) LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('uploader', fn ($teacher) => $teacher->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]))
                ->orWhereHas('classSubject.subject', fn ($subject) => $subject->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])));
        }
        $videos = $videos->latest('id')->paginate(12)->appends($filters);

        return view('demo-videos.catalog', compact('user', 'videos', 'classId', 'search', 'subscribedOnly', 'filters'));
    }

    public function store(Request $request)
    {
        $maxUploadBytes = config('demo-videos.max_upload_bytes');
        $subjectName = $request->input('new_subject_name');
        if (is_string($subjectName)) {
            $request->merge(['new_subject_name' => Str::squish($subjectName)]);
        }
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'curriculum_request_id' => ['nullable', 'integer', 'min:1', 'exists:student_curriculum_requests,id'],
            'class_id' => ['required_without:class_range', 'prohibits:class_range', 'integer'],
            'class_subject_id' => ['required_without:class_range', 'prohibits:class_range', 'integer'],
            'class_range' => ['required_without:class_id', 'string', Rule::in(array_keys(DemoVideo::CLASS_RANGES))],
            'class_ranges' => ['prohibited'],
            'class_ids' => ['prohibited'],
            'subject_id' => ['required_with:class_range', Rule::when($request->input('subject_id') === 'other', ['in:other'], ['integer'])],
            'new_subject_name' => ['required_if:subject_id,other', 'prohibited_unless:subject_id,other', 'prohibits:class_id,class_subject_id',
                'nullable', 'string', 'max:100', 'regex:~\A[\p{L}\p{N}][\p{L}\p{M}\p{N} .&()+/#,\x{27}\x{2019}-]*\z~u'],
            'topic' => ['required', 'string', 'max:150'],
            'monthly_teaching_fee' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'video' => ['required', 'extensions:mp4', File::types(['mp4'])->max($maxUploadBytes / 1024)],
            'syllabus' => ['nullable', File::types(['pdf'])->max('10mb')],
        ], [
            'video.max' => 'Choose an MP4 no larger than 1 GB.',
            'video.uploaded' => 'The server could not receive the video. Try a smaller MP4.',
            'new_subject_name.regex' => 'Enter a subject name using letters, numbers, and ordinary punctuation.',
        ], ['monthly_teaching_fee' => 'monthly teaching fee', 'new_subject_name' => 'subject name']);

        $disk = Storage::disk('local');
        $directory = 'demo-videos';
        $filename = Str::uuid().'.mp4';
        $path = $directory.'/'.$filename;
        $syllabusPath = null;

        try {
            [$video, $automaticReview] = DB::transaction(function () use ($data, $request, $disk, $directory, $filename, $path, &$syllabusPath): array {
                [$classSubject, $additionalOfferings] = $this->uploadOfferings($data);
                abort_unless($disk->makeDirectory($directory), 500, 'Unable to prepare demo video storage.');
                $data['video']->move($disk->path($directory), $filename);
                abort_unless($disk->setVisibility($path, 'private'), 500, 'Unable to store the demo video privately.');
                if (isset($data['syllabus'])) {
                    $syllabusPath = $data['syllabus']->store('demo-syllabi', ['disk' => 'local', 'visibility' => 'private']);
                    abort_if($syllabusPath === false, 500, 'Unable to save the syllabus.');
                }

                $video = new DemoVideo([
                    'user_id' => $request->user()->id,
                    'title' => $data['title'],
                    'class_subject_id' => $classSubject->id,
                    'topic' => $data['topic'],
                    'monthly_teaching_fee' => $data['monthly_teaching_fee'],
                    'file_path' => $path,
                ]);
                $automaticReview = $video->qualifiesForAutomaticReview();
                $video->syllabus_path = $syllabusPath;
                $video->review_status = $automaticReview ? DemoVideo::PENDING : DemoVideo::MANUAL_REVIEW;
                $video->save();
                $video->additionalClassSubjects()->attach($additionalOfferings);
                CurriculumFulfilment::uploaded($video, $data['curriculum_request_id'] ?? null);

                return [$video, $automaticReview];
            });
        } catch (Throwable $exception) {
            $disk->delete($path);
            if (is_string($syllabusPath)) {
                $disk->delete($syllabusPath);
            }
            throw $exception;
        }

        $this->queueProcessing($video, $automaticReview);

        $destination = $request->query('return_to') === 'dashboard' ? 'teacher.dashboard' : 'teacher.demo-videos.index';
        $message = $automaticReview
            ? 'Demo video uploaded. Automatic review is queued, with a target of '.config('demo-videos.automatic_review_target_minutes').' minutes.'
            : 'Demo video uploaded. An admin will review the recording and its monthly teaching fee.';

        if ($request->expectsJson()) {
            $request->session()->flash('success', $message);

            return response()->json(['redirect' => route($destination)], 201);
        }

        return redirect()->route($destination)->with('success', $message);
    }

    private function uploadOfferings(array $data): array
    {
        if (!isset($data['class_range'])) {
            return [ClassSubject::forUpload($data['class_id'], $data['class_subject_id']), collect()];
        }

        $classes = DemoVideo::uploadClassRanges(ClassSubject::uploadOptions())->get($data['class_range']);
        if ($classes === null) {
            throw ValidationException::withMessages(['class_range' => 'Choose a class range available for uploads.']);
        }

        $classIds = $classes->keys();
        $subjectId = $data['subject_id'];
        $newSubject = $subjectId === 'other';
        if ($newSubject) {
            $subjectId = $this->findOrCreateUploadSubject($data['new_subject_name'])->id;
            $now = now();
            DB::table('tbl_class_subjects')->upsert($classIds->sort()->map(fn ($id) => [
                'class_id' => $id, 'subject_id' => $subjectId, 'created_at' => $now, 'updated_at' => $now,
            ])->values()->all(), ['class_id', 'subject_id'], ['subject_id']);
        }

        $offeringsQuery = ClassSubject::available()->where('subject_id', $subjectId)->whereIn('class_id', $classIds);
        $offerings = $offeringsQuery->when($newSubject, fn ($query) => $query->lockForUpdate())->get()->keyBy('class_id');
        if ($offerings->count() !== $classIds->count()) {
            throw ValidationException::withMessages(['subject_id' => 'Choose a subject offered for every selected class.']);
        }

        $classSubject = $offerings->get($classIds->first());

        return [$classSubject, $offerings->where('class_id', '!=', $classSubject->class_id)->pluck('id')];
    }

    private function findOrCreateUploadSubject(string $name): Subject
    {
        $normalized = mb_strtolower($name);
        $subject = Subject::whereRaw('LOWER(name) = ?', [$normalized])->orderBy('id')->first();
        if ($subject === null) {
            $slug = 'custom-'.hash('sha256', $normalized);
            DB::table('tbl_subjects')->upsert([[
                'slug' => $slug, 'name' => $name, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]], ['slug'], ['slug']);
            $subject = Subject::where('slug', $slug)->lockForUpdate()->firstOrFail();
        }
        if (!$subject->is_active) {
            throw ValidationException::withMessages(['new_subject_name' => 'That subject is currently unavailable. Choose another subject.']);
        }

        return $subject;
    }

    public function replace(Request $request, DemoVideo $demoVideo)
    {
        abort_unless((int) $demoVideo->user_id === (int) $request->user()->id, 404);
        abort_if($demoVideo->hasMedia(), 409, 'This demo already has a video file.');

        $data = $request->validate([
            'replacement_video' => ['required', 'extensions:mp4', File::types(['mp4'])->max(config('demo-videos.max_upload_bytes') / 1024)],
        ]);
        $disk = Storage::disk('local');
        $path = $disk->putFileAs('demo-videos', $data['replacement_video'], Str::uuid().'.mp4', 'private');
        abort_if($path === false, 500, 'Unable to store the replacement video.');

        $automaticReview = $demoVideo->qualifiesForAutomaticReview();
        try {
            $updated = DemoVideo::whereKey($demoVideo->id)->where('file_path', $demoVideo->file_path)->update([
                'file_path' => $path,
                'hls_directory' => null,
                'review_status' => $automaticReview ? DemoVideo::PENDING : DemoVideo::MANUAL_REVIEW,
                'review_message' => null,
            ]);
            abort_unless($updated === 1, 409, 'This demo was already updated.');
        } catch (Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }

        $demoVideo->file_path = $path;
        $this->queueProcessing($demoVideo, $automaticReview);

        return redirect()->route('teacher.demo-videos.index')->with('success', 'Replacement uploaded for review. Existing subscriptions are saved.');
    }

    private function queueProcessing(DemoVideo $video, bool $automaticReview): void
    {
        if (!$automaticReview) {
            PortalAlerts::reviewNeeded($video);
        } else {
            try {
                ReviewDemoVideo::dispatch($video->id, $video->file_path);
            } catch (Throwable $exception) {
                report($exception);
                (new ReviewDemoVideo($video->id, $video->file_path))->failed($exception);
            }
        }

        try {
            EncodeDemoVideoStream::dispatch($video->id);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function play(Request $request, DemoVideo $demoVideo)
    {
        $this->authorizePlayback($request, $demoVideo);

        return $this->videoFile($demoVideo->file_path, 'video/mp4');
    }

    public function stream(Request $request, DemoVideo $demoVideo, string $asset)
    {
        $this->authorizePlayback($request, $demoVideo);
        abort_if($demoVideo->hls_directory === null, 404);

        return $this->videoFile(
            $demoVideo->hls_directory.'/'.$asset,
            str_ends_with($asset, '.m3u8') ? 'application/vnd.apple.mpegurl' : 'video/mp2t',
        );
    }

    private function authorizePlayback(Request $request, DemoVideo $demoVideo): void
    {
        $user = $request->user();
        abort_if($user->role === 'teacher' && $demoVideo->user_id !== $user->id, 403);
        abort_if($user->role === 'student' && $demoVideo->review_status !== DemoVideo::APPROVED, 404);
    }

    private function videoFile(string $path, string $type): BinaryFileResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return new BinaryFileResponse($disk->path($path), headers: [
            'Content-Type' => $type,
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], public: false);
    }

    public function subscribe(DemoVideo $demoVideo)
    {
        abort_unless($demoVideo->review_status === DemoVideo::APPROVED && $demoVideo->hasMedia(), 404);

        return redirect()->route('student.demo-videos.checkout', $demoVideo);
    }
}
