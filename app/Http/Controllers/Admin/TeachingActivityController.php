<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DemoVideo;
use App\Models\LiveClass;
use Illuminate\Http\Request;

class TeachingActivityController extends Controller
{
    public function demoVideos(Request $request)
    {
        $user = $request->user();
        $overdue = $request->boolean('overdue');
        $available = DemoVideo::notRejected()->withAvailableMedia();
        $overdueReviews = (clone $available)->whereIn('review_status', [DemoVideo::PENDING, DemoVideo::MANUAL_REVIEW, DemoVideo::REVIEW_FAILED])
            ->where('updated_at', '<=', now()->subMinutes(30));
        $overdueCount = $overdueReviews->count();
        $videos = ($overdue ? $overdueReviews : $available)->with('uploader:id,name', 'classSubject.academicClass', 'classSubject.subject')
            ->withCount('subscriptions')
            ->latest('id')
            ->paginate(12)->withQueryString();

        return view('admin.teaching.demo-videos', compact('user', 'videos', 'overdue', 'overdueCount'));
    }

    public function approveDemoVideo(DemoVideo $demoVideo)
    {
        if (!$demoVideo->hasMedia()) {
            return back()->withErrors(['video' => 'The video file is unavailable and cannot be approved.']);
        }

        if ($demoVideo->review_status === DemoVideo::APPROVED) {
            return back()->with('success', 'Demo video is already approved.');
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
