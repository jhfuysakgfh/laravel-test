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
        $videos = DemoVideo::with('uploader:id,name', 'classSubject.academicClass', 'classSubject.subject')
            ->withCount('subscriptions')
            ->latest('id')
            ->paginate(12);

        return view('admin.teaching.demo-videos', compact('user', 'videos'));
    }

    public function liveClasses()
    {
        $now = now();
        $sessions = LiveClass::with('teacher:id,name', 'classSubject.academicClass', 'classSubject.subject')
            ->withCount('students')
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->paginate(20);

        return view('admin.teaching.live-classes', compact('sessions', 'now'));
    }
}
