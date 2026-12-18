<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\DemoVideo;
use App\Models\DemoVideoSubscription;
use App\Models\Lesson;
use App\Models\LiveClass;
use App\Models\Note;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $accountCounts = User::whereIn('role', ['teacher', 'student'])
            ->selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role');
        $availableDemos = DemoVideo::withAvailableMedia();
        $reviewCounts = (clone $availableDemos)->selectRaw('review_status, COUNT(*) as total')
            ->groupBy('review_status')->pluck('total', 'review_status');

        $now = now();
        $upcomingClasses = LiveClass::scheduled($now);
        $reviewAttention = (clone $availableDemos)->whereIn('review_status', [DemoVideo::PENDING, DemoVideo::MANUAL_REVIEW, DemoVideo::REJECTED, DemoVideo::REVIEW_FAILED])
            ->with('uploader:id,name')->latest('id')->limit(5)->get();

        return view('admin.dashboard', [
            'totalNotes' => Note::byPortalStaff()->count(),
            'totalClasses' => AcademicClass::count(),
            'totalLessons' => Lesson::count(),
            'totalStudents' => $accountCounts->get('student', 0),
            'totalTeachers' => $accountCounts->get('teacher', 0),
            'totalSubscriptions' => DemoVideoSubscription::active()
                ->whereIn('demo_video_id', $availableDemos->approved()->select('demo_videos.id'))->count(),
            'totalLiveClasses' => (clone $upcomingClasses)->count(),
            'reviewCounts' => $reviewCounts,
            'reviewAttention' => $reviewAttention,
            'upcomingClasses' => $upcomingClasses->with('teacher:id,name', 'classSubject.academicClass', 'classSubject.subject')
                ->orderBy('starts_at')->orderBy('id')->limit(5)->get(),
        ]);
    }
}
