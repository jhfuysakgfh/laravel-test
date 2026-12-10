<?php

namespace App\Http\Controllers;

use App\Models\DemoVideo;
use App\Models\ClassSubject;
use App\Models\LiveClass;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LiveClassController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $now = CarbonImmutable::now();
        $sessions = LiveClass::with('teacher:id,name', 'classSubject.academicClass', 'classSubject.subject')
            ->scheduled($now)
            ->when(
                $user->role === 'teacher',
                fn ($query) => $query->where('teacher_id', $user->id)->withCount('students', 'demoSubscribers'),
                fn ($query) => $query->invitedStudent($user->id),
            )
            ->orderBy('starts_at')
            ->orderBy('id')
            ->simplePaginate(15);
        $hasApprovedTeachingDemo = $user->role === 'teacher' && $user->hasApprovedTeachingDemo();
        $demos = $hasApprovedTeachingDemo
            ? $this->schedulingDemos($user->id)->with([
                'classSubject.academicClass', 'classSubject.subject',
                'additionalClassSubjects' => fn ($subjects) => $subjects->available()->with('academicClass', 'subject'),
            ])->latest('id')->get()->filter(fn (DemoVideo $demo) => $demo->hasMedia())
            : collect();

        return view('live-classes.index', compact('user', 'sessions', 'now', 'demos', 'hasApprovedTeachingDemo'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->hasApprovedTeachingDemo(), 403, 'Your demo video and monthly fee must be approved before you can schedule a live class.');

        $data = $request->validate([
            'demo_video_id' => ['required', 'integer'],
            'class_subject_id' => ['nullable', 'integer'],
            'topic' => ['required', 'string', 'max:150'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'duration' => ['required', 'integer', 'min:15', 'max:180'],
            'meeting_url' => ['required', 'string', 'max:2048', 'url:https'],
        ], [], ['demo_video_id' => 'demo video']);

        $demo = $this->schedulingDemos($request->user()->id)->find($data['demo_video_id']);
        if (!$demo || !$demo->hasMedia()) {
            throw ValidationException::withMessages(['demo_video_id' => 'Choose one of your approved demo videos for an active class and subject.']);
        }

        $classSubjectId = $data['class_subject_id'] ?? $demo->class_subject_id;
        $offeringAvailable = (int) $classSubjectId === (int) $demo->class_subject_id
            ? ClassSubject::available()->whereKey($classSubjectId)->exists()
            : $demo->additionalClassSubjects()->available()->whereKey($classSubjectId)->exists();
        if (!$offeringAvailable) {
            throw ValidationException::withMessages(['class_subject_id' => 'Choose an active class offered by this demo.']);
        }

        $startsAt = $this->futureStart($data['starts_at']);
        LiveClass::create([
            'teacher_id' => $request->user()->id,
            'class_subject_id' => $classSubjectId,
            'demo_video_id' => $demo->id,
            'topic' => $data['topic'],
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addMinutes((int) $data['duration']),
            'meeting_url' => $data['meeting_url'],
        ]);

        return redirect()->route('teacher.live-classes.index')
            ->with('success', 'Live class scheduled. Subscribers to this demo can see it in their portal.');
    }

    private function schedulingDemos(int $teacherId): Builder
    {
        return DemoVideo::approvedWithFee()->where('user_id', $teacherId)
            ->where(fn (Builder $videos) => $videos
                ->whereHas('classSubject', fn (Builder $subject) => $subject->available())
                ->orWhereHas('additionalClassSubjects', fn (Builder $subject) => $subject->available()));
    }

    public function reschedule(Request $request, LiveClass $liveClass)
    {
        abort_unless((int) $liveClass->teacher_id === $request->user()->id, 404);
        $bag = 'reschedule'.$liveClass->id;
        $data = $request->validateWithBag($bag, [
            'new_start' => ['required', 'date_format:Y-m-d\TH:i'],
            'new_duration' => ['required', 'integer', 'min:15', 'max:180'],
        ]);
        $startsAt = $this->futureStart($data['new_start'], 'new_start', $bag);
        $updated = LiveClass::whereKey($liveClass->id)->scheduled(now())->update([
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addMinutes((int) $data['new_duration']),
            'rescheduled_at' => now(),
        ]);
        abort_unless($updated, 404);

        return back()->with('success', 'Class rescheduled. Update the time in your meeting service too.');
    }

    public function cancel(Request $request, LiveClass $liveClass)
    {
        abort_unless((int) $liveClass->teacher_id === $request->user()->id, 404);
        $now = now();
        LiveClass::whereKey($liveClass->id)->scheduled($now)->update(['cancelled_at' => $now]);

        return back()->with('success', 'Class removed from the portal schedule. Cancel the external meeting too.');
    }

    private function futureStart(string $value, string $field = 'starts_at', string $bag = 'default'): CarbonImmutable
    {
        $start = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $value, LiveClass::SCHEDULE_TIMEZONE)->utc();
        if ($start->lte(CarbonImmutable::now())) {
            throw ValidationException::withMessages([$field => 'Choose a start time in the future.'])->errorBag($bag);
        }

        return $start;
    }

    public function join(Request $request, LiveClass $liveClass)
    {
        $user = $request->user();
        $now = CarbonImmutable::now();
        abort_unless($liveClass->cancelled_at === null && $now->lt($liveClass->ends_at), 404);

        if ($user->role === 'teacher') {
            abort_unless((int) $liveClass->teacher_id === $user->id, 404);
        } elseif ($user->role === 'student') {
            abort_unless(
                $now->gte($liveClass->starts_at) && LiveClass::whereKey($liveClass->id)->invitedStudent($user->id)->exists(),
                404,
            );
        } else {
            abort_unless($user->isAdmin(), 403);
        }

        return redirect()->away($liveClass->meeting_url, 302, [
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
