<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DemoVideo;
use App\Models\LiveClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TeachingActivityController extends Controller
{
    public function demoVideos(Request $request)
    {
        $user = $request->user();
        $overdue = $request->boolean('overdue');
        $overdueReviews = DemoVideo::whereIn('review_status', [DemoVideo::PENDING, DemoVideo::MANUAL_REVIEW, DemoVideo::REVIEW_FAILED])
            ->where('updated_at', '<=', now()->subMinutes(30));
        $overdueCount = $overdueReviews->count();
        $videos = ($overdue ? $overdueReviews : DemoVideo::query())->with('uploader:id,name', 'classSubject.academicClass', 'classSubject.subject')
            ->notRejected()
            ->withCount('subscriptions')
            ->latest('id')
            ->paginate(12)->withQueryString();

        return view('admin.teaching.demo-videos', compact('user', 'videos', 'overdue', 'overdueCount'));
    }

    public function approveDemoVideo(DemoVideo $demoVideo)
    {
        if ($demoVideo->review_status === DemoVideo::APPROVED) {
            return back()->with('success', 'Demo video is already approved.');
        }

        if (!Storage::disk('local')->exists($demoVideo->file_path)) {
            return back()->withErrors(['video' => 'The video file is unavailable and cannot be approved.']);
        }

        DemoVideo::whereKey($demoVideo->id)->where('review_status', '!=', DemoVideo::APPROVED)->update([
            'review_status' => DemoVideo::APPROVED,
            'review_message' => null,
        ]);

        return back()->with('success', 'Demo video approved and available to students.');
    }

    public function rejectDemoVideo(Request $request, DemoVideo $demoVideo)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ], [], ['reason' => 'rejection reason']);

        $updated = DemoVideo::whereKey($demoVideo->id)->where('review_status', '!=', DemoVideo::APPROVED)->update([
            'review_status' => DemoVideo::REJECTED,
            'review_message' => $data['reason'],
        ]);

        if (!$updated) {
            return back()->withErrors(['video' => 'This demo video has already been approved.']);
        }

        return back()->with('success', 'Demo video rejected and removed from the list. The teacher can see your reason in their review notices.');
    }

    public function liveClasses()
    {
        $now = now();
        $sessions = LiveClass::with('teacher:id,name', 'classSubject.academicClass', 'classSubject.subject')
            ->withCount('students', 'demoSubscribers')
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->paginate(20);

        return view('admin.teaching.live-classes', compact('sessions', 'now'));
    }
}
