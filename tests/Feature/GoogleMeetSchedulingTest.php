<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\DemoVideo;
use App\Models\GoogleCalendarConnection;
use App\Models\LiveClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GoogleMeetSchedulingTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'https://oauth2.googleapis.com/token';

    private const EVENTS = 'https://www.googleapis.com/calendar/v3/calendars/primary/events';

    public function test_google_connection_verifies_oauth_state_and_encrypts_the_refresh_token(): void
    {
        $this->configureGoogle();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $this->actingAs($student)->post(route('teacher.google-calendar.connect'))->assertForbidden();
        $this->actingAs($teacher)->get(route('teacher.google-calendar.callback', ['state' => 'wrong', 'code' => 'code']))->assertForbidden();

        Http::preventStrayRequests();
        Http::fake([
            self::TOKEN => Http::response(['access_token' => 'example-access-token', 'refresh_token' => 'example-refresh-token']),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response(['sub' => 'example-google-subject']),
        ]);
        $response = $this->post(route('teacher.google-calendar.connect'))->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $params);
        $this->assertSame('S256', $params['code_challenge_method']);
        $this->assertSame('https://portal.example.test/teacher/google-calendar/callback', $params['redirect_uri']);
        $callback = route('teacher.google-calendar.callback', ['state' => $params['state'], 'code' => 'example-code']);
        $this->get($callback)->assertRedirectToRoute('teacher.live-classes.index')->assertSessionHasNoErrors();
        $this->get($callback)->assertForbidden();
        $this->assertSame('example-refresh-token', GoogleCalendarConnection::findOrFail($teacher->id)->refresh_token);
        $this->assertNotSame('example-refresh-token', DB::table('google_calendar_connections')->value('refresh_token'));
        Http::assertSent(fn (Request $request) => $request->url() === self::TOKEN
            && $request['grant_type'] === 'authorization_code'
            && rtrim(strtr(base64_encode(hash('sha256', $request['code_verifier'], true)), '+/', '-_'), '=') === $params['code_challenge']);
    }

    public function test_scheduling_creates_a_meet_and_syncs_changes_while_preserving_portal_access_rules(): void
    {
        $this->configureGoogle();
        $this->travelTo(Carbon::parse('2026-12-12 08:00:00', 'UTC'));
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $outsider = User::factory()->create(['role' => 'student']);
        $class = AcademicClass::create(['name' => 'Class 5', 'grade_number' => 5, 'is_active' => true]);
        $subject = Subject::create(['name' => 'Mathematics', 'slug' => 'mathematics', 'is_active' => true]);
        $offering = $class->classSubjects()->create(['subject_id' => $subject->id]);
        $demo = DemoVideo::create([
            'user_id' => $teacher->id, 'class_subject_id' => $offering->id, 'title' => 'Demo',
            'file_path' => 'demo-videos/google-test.mp4', 'monthly_teaching_fee' => '500.00',
        ]);
        $demo->forceFill(['review_status' => DemoVideo::APPROVED])->save();
        Storage::fake('local')->put($demo->file_path, 'video fixture');
        $demo->subscriptions()->create(['student_id' => $student->id]);
        $schedule = [
            'demo_video_id' => $demo->id, 'topic' => 'Fractions workshop', 'starts_at' => '2026-12-12T15:00',
            'duration' => 45, 'meeting_type' => 'google_meet',
        ];
        $this->actingAs($teacher)->post(route('teacher.live-classes.store'), $schedule)->assertSessionHasErrors('meeting_type');
        $connection = new GoogleCalendarConnection(['google_subject' => 'subject', 'refresh_token' => 'refresh']);
        $connection->user_id = $teacher->id;
        $connection->save();

        $meet = 'https://meet.google.com/abc-defg-hij';
        $rejectUpdate = true;
        Http::preventStrayRequests();
        Http::fake([
            self::TOKEN => Http::response(['access_token' => 'example-access']),
            self::EVENTS.'*' => function (Request $request) use ($meet, &$rejectUpdate) {
                return match ($request->method()) {
                    'POST' => Http::response(['conferenceData' => ['createRequest' => ['status' => ['statusCode' => 'pending']]]]),
                    'GET' => Http::response(['conferenceData' => ['entryPoints' => [['entryPointType' => 'video', 'uri' => $meet]]]]),
                    'PATCH' => $rejectUpdate ? Http::response([], 403) : Http::response(['hangoutLink' => $meet]),
                    'DELETE' => Http::response('', 204),
                };
            },
        ]);
        $this->get(route('teacher.live-classes.index'))->assertOk()->assertSee('Create a Google Meet');
        $this->post(route('teacher.live-classes.store'), $schedule)->assertRedirectToRoute('teacher.live-classes.index')->assertSessionHasNoErrors();
        $session = LiveClass::sole();
        $this->assertSame($meet, $session->meeting_url);
        Http::assertSent(fn (Request $request) => $request->url() === self::EVENTS.'?conferenceDataVersion=1'
            && $request['conferenceData']['createRequest']['conferenceSolutionKey']['type'] === 'hangoutsMeet'
            && $request['id'] === $session->google_calendar_event_id
            && $request['start']['dateTime'] === '2026-12-12T09:30:00+00:00'
            && !isset($request['attendees']));

        $reschedule = route('teacher.live-classes.reschedule', $session);
        $change = ['new_start' => '2026-12-12T16:00', 'new_duration' => 30];
        $this->patch($reschedule, $change)->assertSessionHasErrorsIn('reschedule'.$session->id, ['new_start']);
        $this->assertSame('09:30', $session->fresh()->starts_at->format('H:i'));
        $rejectUpdate = false;
        $this->patch($reschedule, $change)->assertSessionHasNoErrors();
        $this->assertSame('10:30', $session->fresh()->starts_at->format('H:i'));

        $join = route('student.live-classes.join', $session);
        $this->actingAs($student)->get($join)->assertNotFound();
        $this->travelTo(Carbon::parse('2026-12-12 10:30:00', 'UTC'));
        $this->actingAs($outsider)->get($join)->assertNotFound();
        $this->actingAs($student)->get($join)->assertRedirect($meet);
        $this->actingAs($teacher)->patch(route('teacher.live-classes.cancel', $session))->assertSessionHasNoErrors();
        foreach (['scheduled', 'rescheduled', 'cancelled'] as $action) {
            $this->assertDatabaseHas('portal_notifications', ['user_id' => $student->id, 'title' => "Live class $action"]);
            $this->assertDatabaseMissing('portal_notifications', ['user_id' => $outsider->id, 'title' => "Live class $action"]);
        }
        Http::assertSent(fn (Request $request) => $request->method() === 'DELETE' && $request->url() === self::EVENTS.'/'.$session->google_calendar_event_id);
        $this->actingAs($student)->get($join)->assertNotFound();
    }

    private function configureGoogle(): void
    {
        config([
            'app.url' => 'https://portal.example.test',
            'services.google_calendar.client_id' => 'example-client-id',
            'services.google_calendar.client_secret' => 'example-client-secret',
            'services.google_calendar.redirect_uri' => null,
        ]);
    }
}
