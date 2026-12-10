<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\ClassChat;
use App\Models\DemoVideo;
use App\Models\LiveClass;
use App\Models\Note;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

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
            $subjectTeachers = (clone $teachers)->where(function ($query) use ($preferredSubject) {
                $query->whereIn('id', Note::where('class_subject_id', $preferredSubject->id)->select('user_id'))
                    ->orWhereIn('id', DemoVideo::approved()->where('class_subject_id', $preferredSubject->id)->select('user_id'))
                    ->orWhereIn('id', LiveClass::where('class_subject_id', $preferredSubject->id)->whereNull('cancelled_at')->select('teacher_id'));
            })->get(['name']);

            if ($subjectTeachers->isEmpty()) {
                $subjectTeachers = $teachers->where(function ($query) use ($preferredSubject) {
                    $query->where('teaching_subject_id', $preferredSubject->subject_id)
                        ->orWhereHas('teachingSubjects', fn ($subjects) => $subjects->whereKey($preferredSubject->subject_id));
                })->get(['name']);
            }
        }

        $notes = Note::with('uploader:id,name', 'classSubject.academicClass', 'classSubject.subject')->latest('id')->limit(3)->get();
        $videos = DemoVideo::approved()
            ->withSubscriptionStatus($user->id)
            ->with('uploader:id,name', 'classSubject.academicClass', 'classSubject.subject')
            ->latest('id')
            ->lazy(25)
            ->filter(fn (DemoVideo $video) => $video->hasMedia())
            ->take(3)
            ->collect();

        $now = now();
        $sessions = LiveClass::invitedStudent($user->id)
            ->with('teacher:id,name', 'classSubject.academicClass', 'classSubject.subject')
            ->scheduled($now)
            ->orderBy('starts_at')
            ->orderBy('id')
            ->limit(3)
            ->get();
        $liveClassUpdates = LiveClass::invitedStudent($user->id)
            ->whereNotNull('demo_video_id')
            ->where('updated_at', '>=', $now->copy()->subDays(7))
            ->latest('updated_at')->latest('id')->limit(5)->get();

        $chatGroups = ClassChat::accessibleGroups($user)->orderBy('grade_number')->orderBy('class_id')
            ->orderBy('teacher_id')->limit(5)->get();

        return view('student.dashboard', compact('classes', 'selectedClass', 'preferredSubject', 'subjectTeachers', 'notes', 'user', 'videos', 'sessions', 'liveClassUpdates', 'now', 'chatGroups'));
    }
}
