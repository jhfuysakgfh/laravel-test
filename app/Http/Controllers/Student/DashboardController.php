<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\ClassChat;
use App\Models\DemoVideo;
use App\Models\DemoVideoSubscription;
use App\Models\LiveClass;
use App\Models\Note;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $availableDemos = DemoVideo::approved()->forStudentClass($user)->withAvailableMedia();
        $availableDemoIds = (clone $availableDemos)->select('demo_videos.id');

        $classes = AcademicClass::where('is_active', true)
            ->with([
                'board:id,name',
                'classSubjects' => fn ($query) => $query
                    ->whereHas('subject', fn ($subject) => $subject->where('is_active', true))
                    ->with('subject')
                    ->withCount(['chapters' => fn ($chapter) => $chapter->where('is_published', true)]),
            ])
            ->orderBy('grade_number')
            ->orderBy('id')
            ->get();

        $selectedClass = $classes->firstWhere(
            'id',
            (int) $request->query('class_id', $user->preferred_class_id)
        );

        if (!$selectedClass) {
            $selectedClass = $classes->first();
        }

        $preferredSubject = $selectedClass?->classSubjects->firstWhere('id', $user->preferred_class_subject_id);
        $subjectTeachers = collect();
        if ($preferredSubject) {
            $teachers = User::where('role', 'teacher')->orderBy('name')->orderBy('id')->limit(5);
            $subjectTeachers = (clone $teachers)->where(function ($query) use ($preferredSubject, $availableDemos) {
                $query->whereIn('id', Note::where('class_subject_id', $preferredSubject->id)->select('user_id'))
                    ->orWhereIn('id', (clone $availableDemos)->where('class_subject_id', $preferredSubject->id)->select('user_id'))
                    ->orWhereIn('id', LiveClass::where('class_subject_id', $preferredSubject->id)->whereNull('cancelled_at')
                        ->forPublishedDemosOrLegacy($availableDemos)->select('teacher_id'));
            })->get(['name', 'class_start_date']);

            if ($subjectTeachers->isEmpty()) {
                $subjectTeachers = $teachers->where(function ($query) use ($preferredSubject) {
                    $query->where('teaching_subject_id', $preferredSubject->subject_id)
                        ->orWhereHas('teachingSubjects', fn ($subjects) => $subjects->whereKey($preferredSubject->subject_id));
                })->get(['name', 'class_start_date']);
            }
        }

        $notes = Note::with('uploader:id,name,class_start_date', 'classSubject.academicClass', 'classSubject.subject')->latest('id')->limit(3)->get();
        // Browsing another class's chapters does not change the student's demo access.
        $demoClass = $classes->firstWhere('id', $user->preferred_class_id);
        $demoSubjects = $demoClass?->classSubjects ?? collect();
        $videos = (clone $availableDemos)
            ->withSubscriptionStatus($user->id)
            ->with('uploader:id,name,class_start_date', 'classSubject.academicClass', 'classSubject.subject',
                'additionalClassSubjects:id,class_id')
            ->latest('id')->get();
        $subjectVideos = [];
        $generalVideos = [];
        foreach ($videos as $video) {
            if (!$video->class_subject_id && $video->additionalClassSubjects->isEmpty()) {
                if (count($generalVideos) < 3) {
                    $generalVideos[] = $video;
                }
                continue;
            }
            $offering = $video->classSubject?->class_id == $demoClass?->id
                ? $video->classSubject
                : $video->additionalClassSubjects->firstWhere('class_id', $demoClass?->id);
            if ($offering) {
                $subjectVideos[$offering->id] ??= $video;
            }
        }

        $now = now();
        $demoRenewals = DemoVideoSubscription::where('student_id', $user->id)
            ->where('expires_at', '<=', $now->copy()->addWeek())
            ->whereIn('demo_video_id', $availableDemoIds)
            ->with('demoVideo')->latest('expires_at')->get();
        $batchRenewals = DB::table('batch_subscriptions as subscriptions')
            ->join('course_batches as batches', 'batches.id', '=', 'subscriptions.batch_id')
            ->join('marketplace_courses as courses', 'courses.id', '=', 'batches.course_id')
            ->where('subscriptions.student_id', $user->id)->where('courses.status', 'approved')
            ->where('batches.ends_on', '>=', now('Asia/Kolkata')->toDateString())
            ->where('subscriptions.expires_at', '<=', $now->copy()->addWeek())
            ->select('subscriptions.batch_id', 'subscriptions.expires_at', 'batches.ends_on', 'courses.id as course_id', 'courses.title')
            ->latest('subscriptions.expires_at')->get()
            ->filter(fn ($batch) => Carbon::parse($batch->expires_at)
                ->lt(Carbon::parse($batch->ends_on, 'Asia/Kolkata')->addDay()));
        $sessions = LiveClass::invitedStudent($user->id)
            ->forPublishedDemosOrLegacy($availableDemos)
            ->with('teacher:id,name', 'classSubject.academicClass', 'classSubject.subject')
            ->scheduled($now)
            ->orderBy('starts_at')
            ->orderBy('id')
            ->limit(3)
            ->get();
        $liveClassUpdates = LiveClass::invitedStudent($user->id)
            ->whereIn('demo_video_id', $availableDemoIds)
            ->where('updated_at', '>=', $now->copy()->subDays(7))
            ->latest('updated_at')->latest('id')->limit(5)->get();

        $chatGroups = ClassChat::accessibleGroups($user)->whereIn('videos.id', $availableDemoIds->toBase())
            ->orderBy('grade_number')->orderBy('class_id')
            ->orderBy('teacher_id')->limit(5)->get();

        return view('student.dashboard', compact('classes', 'selectedClass', 'preferredSubject', 'subjectTeachers', 'notes', 'user',
            'demoClass', 'demoSubjects', 'subjectVideos', 'generalVideos', 'sessions', 'liveClassUpdates', 'now', 'chatGroups', 'demoRenewals', 'batchRenewals'));
    }
}
