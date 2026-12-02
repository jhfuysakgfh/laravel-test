<?php

namespace App\Http\Controllers;

use App\Jobs\ReviewDemoVideo;
use App\Models\ClassSubject;
use App\Models\DemoVideo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class DemoVideoController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $subscribedOnly = $user->role === 'student' && $request->query('filter') === 'subscribed';
        $reviewStatus = $request->query('review_status');
        if ($user->role !== 'teacher' || !is_string($reviewStatus) || !isset(DemoVideo::REVIEW_LABELS[$reviewStatus])) {
            $reviewStatus = null;
        }
        $videos = DemoVideo::with('uploader:id,name', 'classSubject.academicClass', 'classSubject.subject')
            ->when(
                $user->role === 'teacher',
                fn ($query) => $query->where('user_id', $user->id),
                fn ($query) => $query->approved()->withSubscriptionStatus($user->id),
            )
            ->when($subscribedOnly, fn ($query) => $query->whereHas('subscriptions', fn ($subscriptions) => $subscriptions->where('student_id', $user->id)))
            ->when($reviewStatus, fn ($query, $status) => $query->where('review_status', $status))
            ->latest('id')
            ->paginate(12);

        if ($subscribedOnly) {
            $videos->appends(['filter' => 'subscribed']);
        }
        if ($reviewStatus !== null) {
            $videos->appends(['review_status' => $reviewStatus]);
        }

        $classes = $user->role === 'teacher' ? ClassSubject::uploadOptions() : collect();

        return view('demo-videos.index', compact('user', 'videos', 'classes', 'subscribedOnly', 'reviewStatus'));
    }

    public function store(Request $request)
    {
        $maxUploadMiB = config('demo-videos.max_upload_mib');
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'class_id' => ['required', 'integer'],
            'class_subject_id' => ['required', 'integer'],
            'topic' => ['required', 'string', 'max:150'],
            'video' => ['required', File::types(['mp4'])->max($maxUploadMiB * 1024)],
        ], [
            'video.max' => "Choose an MP4 no larger than {$maxUploadMiB} MiB.",
            'video.uploaded' => 'The server could not receive the video. Try a smaller MP4.',
        ]);

        $classSubject = ClassSubject::forUpload($data['class_id'], $data['class_subject_id']);

        $disk = Storage::disk('local');
        $path = $disk->putFile('demo-videos', $data['video']);
        abort_if($path === false, 500, 'Unable to store the demo video.');

        try {
            $video = DemoVideo::create([
                'user_id' => $request->user()->id,
                'title' => $data['title'],
                'class_subject_id' => $classSubject->id,
                'topic' => $data['topic'],
                'file_path' => $path,
            ]);
        } catch (Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }

        try {
            ReviewDemoVideo::dispatch($video->id);
        } catch (Throwable $exception) {
            report($exception);
            (new ReviewDemoVideo($video->id))->failed($exception);
        }

        $destination = $request->query('return_to') === 'dashboard' ? 'teacher.dashboard' : 'teacher.demo-videos.index';

        return redirect()->route($destination)
            ->with('success', 'Demo video uploaded. It will appear for students after it passes review.');
    }

    public function play(Request $request, DemoVideo $demoVideo)
    {
        $user = $request->user();
        abort_if($user->role === 'teacher' && $demoVideo->user_id !== $user->id, 403);
        abort_if($user->role === 'student' && $demoVideo->review_status !== DemoVideo::APPROVED, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($demoVideo->file_path), 404);

        return new BinaryFileResponse($disk->path($demoVideo->file_path), headers: [
            'Content-Type' => 'video/mp4',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], public: false);
    }

    public function subscribe(Request $request, DemoVideo $demoVideo)
    {
        abort_unless($demoVideo->review_status === DemoVideo::APPROVED, 404);

        $subscription = $demoVideo->subscriptions()->firstOrCreate(['student_id' => $request->user()->id]);

        return back()->with('success', $subscription->wasRecentlyCreated
            ? 'You subscribed for free.'
            : 'You are already subscribed.');
    }
}
