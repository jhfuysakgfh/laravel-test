<?php

namespace App\Http\Controllers;

use App\Models\ClassSubject;
use App\Models\DemoVideo;
use App\Models\LiveClass;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
                fn ($query) => $query->where('teacher_id', $user->id)->with('students:id,email'),
                fn ($query) => $query->invitedStudent($user->id),
            )
            ->orderBy('starts_at')
            ->orderBy('id')
            ->simplePaginate(15);
        $classes = $user->role === 'teacher' ? ClassSubject::uploadOptions() : collect();
        $demos = $user->role === 'teacher'
            ? DemoVideo::approved()->where('user_id', $user->id)->has('subscriptions')->latest('id')->get(['id', 'title'])
            : collect();

        return view('live-classes.index', compact('user', 'sessions', 'classes', 'now', 'demos'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer'],
            'class_subject_id' => ['required', 'integer'],
            'topic' => ['required', 'string', 'max:150'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'duration' => ['required', 'integer', 'min:15', 'max:180'],
            'meeting_url' => ['required', 'string', 'max:2048', 'url:https'],
            'invite_emails' => ['nullable', 'string', 'max:25000'],
            'demo_video_id' => ['nullable', 'integer', 'required_with:subscriber_ids'],
            'subscriber_ids' => ['nullable', 'array', 'max:250'],
            'subscriber_ids.*' => ['required', 'integer', 'distinct'],
        ]);

        $startsAt = $this->futureStart($data['starts_at']);

        $classSubject = ClassSubject::forUpload($data['class_id'], $data['class_subject_id']);
        $subscriberIds = $data['subscriber_ids'] ?? [];
        if ($subscriberIds) {
            $demo = DemoVideo::approved()->where('user_id', $request->user()->id)->find($data['demo_video_id']);
            if (!$demo || $demo->subscriptions()->whereIn('student_id', $subscriberIds)
                ->whereHas('student', fn ($query) => $query->where('role', 'student'))->count() !== count($subscriberIds)) {
                throw ValidationException::withMessages(['subscriber_ids' => 'Choose subscribers from one of your approved demo videos.']);
            }
        }
        $studentIds = array_unique(array_merge($subscriberIds, $this->studentIds($data['invite_emails'] ?? '', 'invite_emails')));
        if (count($studentIds) > 250) {
            throw ValidationException::withMessages(['subscriber_ids' => 'A class can have up to 250 invited students in total.']);
        }

        DB::transaction(function () use ($request, $classSubject, $data, $startsAt, $studentIds) {
            $session = LiveClass::create([
                'teacher_id' => $request->user()->id,
                'class_subject_id' => $classSubject->id,
                'topic' => $data['topic'],
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->addMinutes((int) $data['duration']),
                'meeting_url' => $data['meeting_url'],
            ]);
            $session->students()->attach($studentIds);
        });

        return redirect()->route('teacher.live-classes.index')
            ->with('success', $studentIds
                ? 'Live class scheduled. Invited students can see it in the portal.'
                : 'Live class scheduled. It stays private until you add students.');
    }

    public function subscribers(Request $request, DemoVideo $demoVideo)
    {
        abort_unless($demoVideo->user_id === $request->user()->id && $demoVideo->review_status === DemoVideo::APPROVED, 404);

        $students = User::where('role', 'student')
            ->whereIn('id', $demoVideo->subscriptions()->select('student_id'))
            ->orderBy('name')->orderBy('id')->get(['id', 'name']);

        return response()->json($students, 200, ['Cache-Control' => 'private, no-store']);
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

    public function updateStudents(Request $request, LiveClass $liveClass)
    {
        abort_unless((int) $liveClass->teacher_id === $request->user()->id, 404);

        $data = $request->validateWithBag('liveClass'.$liveClass->id, [
            'student_emails' => ['nullable', 'string', 'max:25000'],
        ]);
        $studentIds = $this->studentIds($data['student_emails'] ?? '', 'student_emails', 'liveClass'.$liveClass->id);

        DB::transaction(function () use ($liveClass, $studentIds) {
            $session = LiveClass::scheduled(now())->lockForUpdate()->findOrFail($liveClass->id);
            $session->students()->sync($studentIds);
        });

        return back()->with('success', 'Student access updated.');
    }

    private function studentIds(string $input, string $field, string $errorBag = 'default'): array
    {
        $emails = collect(preg_split('/[\s,;]+/', mb_strtolower($input), -1, PREG_SPLIT_NO_EMPTY))
            ->unique()->values();

        if ($emails->count() > 250) {
            throw ValidationException::withMessages([
                $field => 'A class can have up to 250 invited student accounts.',
            ])->errorBag($errorBag);
        }

        $students = $emails->isEmpty() ? collect() : User::where('role', 'student')
            ->whereIn(DB::raw('LOWER(email)'), $emails)
            ->get(['id', 'email']);

        if ($emails->count() !== $students->count()
            || $emails->diff($students->pluck('email')->map(fn ($email) => mb_strtolower($email)))->isNotEmpty()) {
            throw ValidationException::withMessages([
                $field => 'Use the portal email address of each student. One or more addresses don’t match a student account.',
            ])->errorBag($errorBag);
        }

        return $students->pluck('id')->all();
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
                $now->gte($liveClass->starts_at) && $liveClass->students()->whereKey($user->id)->exists(),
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
