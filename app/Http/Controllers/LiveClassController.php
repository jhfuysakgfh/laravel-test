<?php

namespace App\Http\Controllers;

use App\Services\PortalAlerts;
use App\Models\DemoVideo;
use App\Models\ClassSubject;
use App\Models\GoogleCalendarConnection;
use App\Models\LiveClass;
use App\Models\User;
use App\Services\GoogleCalendar;
use App\Services\GoogleMeetUnavailable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class LiveClassController extends Controller
{
    public function __construct(private GoogleCalendar $googleCalendar) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $now = CarbonImmutable::now();
        $sessions = LiveClass::with('teacher:id,name', 'classSubject.academicClass', 'classSubject.subject', 'activities.answers', 'attendance.student:id,name',
                'students:id,name', 'demoSubscribers.student:id,name')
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

        $googleCalendarConfigured = $user->role === 'teacher' && $this->googleCalendar->configured();
        $googleCalendarConnected = $googleCalendarConfigured && GoogleCalendarConnection::whereKey($user->id)->exists();

        return view('live-classes.index', compact('user', 'sessions', 'now', 'demos', 'hasApprovedTeachingDemo',
            'googleCalendarConfigured', 'googleCalendarConnected'));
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
            'meeting_type' => ['nullable', Rule::in(['link', 'google_meet'])],
            'meeting_url' => ['exclude_if:meeting_type,google_meet', 'required', 'string', 'max:2048', 'url:https'],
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
        $attributes = [
            'teacher_id' => $request->user()->id,
            'class_subject_id' => $classSubjectId,
            'demo_video_id' => $demo->id,
            'topic' => $data['topic'],
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addMinutes((int) $data['duration']),
        ];
        if (($data['meeting_type'] ?? 'link') === 'google_meet') {
            $this->scheduleGoogleMeeting($attributes);
        } else {
            PortalAlerts::schedule(LiveClass::create($attributes + ['meeting_url' => $data['meeting_url']]), 'scheduled');
        }

        return redirect()->route('teacher.live-classes.index')
            ->with('success', 'Live class scheduled. Subscribers to this demo can see it in their portal.');
    }

    private function scheduleGoogleMeeting(array $attributes): void
    {
        $teacherId = $attributes['teacher_id'];
        $connection = null;
        $meeting = null;
        try {
            DB::transaction(function () use ($teacherId, $attributes, &$connection, &$meeting): void {
                User::lockForUpdate()->findOrFail($teacherId);
                $connection = $this->googleConnection($teacherId);
                $meeting = $this->googleCalendar->createMeeting(
                    $connection, $attributes['topic'], $attributes['starts_at'], $attributes['ends_at'],
                );
                PortalAlerts::schedule(LiveClass::create($attributes + $meeting), 'scheduled');
            });
        } catch (GoogleMeetUnavailable $exception) {
            throw ValidationException::withMessages(['meeting_type' => $exception->getMessage()]);
        } catch (Throwable $exception) {
            if ($meeting !== null) {
                try {
                    $this->googleCalendar->cancelMeeting($connection, $meeting['google_calendar_event_id']);
                } catch (GoogleMeetUnavailable) {
                    logger()->warning('Could not confirm cleanup of an unlinked Google Calendar event.');
                }
            }
            throw $exception;
        }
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
        $endsAt = $startsAt->addMinutes((int) $data['new_duration']);
        if ($liveClass->google_calendar_event_id !== null) {
            try {
                $this->updateGoogleMeeting($liveClass, $startsAt, $endsAt);
            } catch (GoogleMeetUnavailable $exception) {
                throw ValidationException::withMessages(['new_start' => $exception->getMessage()])->errorBag($bag);
            }

            return back()->with('success', 'Class rescheduled in Seekhoza and Google Calendar.');
        }
        $updated = LiveClass::whereKey($liveClass->id)->scheduled(now())->update([
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'rescheduled_at' => now(),
        ]);
        abort_unless($updated, 404);
        PortalAlerts::schedule($liveClass->refresh(), 'rescheduled');

        return back()->with('success', 'Class rescheduled. Update the time in your meeting service too.');
    }

    public function cancel(Request $request, LiveClass $liveClass)
    {
        abort_unless((int) $liveClass->teacher_id === $request->user()->id, 404);
        if ($liveClass->google_calendar_event_id !== null) {
            try {
                $this->updateGoogleMeeting($liveClass);
            } catch (GoogleMeetUnavailable $exception) {
                return back()->withErrors(['google_calendar' => $exception->getMessage()]);
            }

            return back()->with('success', 'Class cancelled in Seekhoza and Google Calendar.');
        }
        $now = now();
        $updated = LiveClass::whereKey($liveClass->id)->scheduled($now)->update(['cancelled_at' => $now]);
        if ($updated) {
            PortalAlerts::schedule($liveClass->refresh(), 'cancelled');
        }

        return back()->with('success', 'Class removed from the portal schedule. Cancel the external meeting too.');
    }

    private function updateGoogleMeeting(LiveClass $liveClass, ?CarbonImmutable $startsAt = null, ?CarbonImmutable $endsAt = null): void
    {
        DB::transaction(function () use ($liveClass, $startsAt, $endsAt): void {
            User::lockForUpdate()->findOrFail($liveClass->teacher_id);
            $session = LiveClass::scheduled(now())->lockForUpdate()->findOrFail($liveClass->id);
            $connection = $this->googleConnection($session->teacher_id);
            if ($startsAt === null) {
                $this->googleCalendar->cancelMeeting($connection, $session->google_calendar_event_id);
                $session->cancelled_at = now();
            } else {
                $this->googleCalendar->moveMeeting($connection, $session->google_calendar_event_id, $startsAt, $endsAt);
                $session->starts_at = $startsAt;
                $session->ends_at = $endsAt;
                $session->rescheduled_at = now();
            }
            $session->save();
            PortalAlerts::schedule($session, $session->cancelled_at ? 'cancelled' : 'rescheduled');
        });
    }

    private function googleConnection(int $teacherId): GoogleCalendarConnection
    {
        $connection = $this->googleCalendar->configured() ? GoogleCalendarConnection::find($teacherId) : null;
        if ($connection === null) {
            throw new GoogleMeetUnavailable('Connect Google Calendar before scheduling or updating a Google Meet class.');
        }

        return $connection;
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
