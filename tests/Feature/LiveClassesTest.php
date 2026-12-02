<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\DemoVideo;
use App\Models\LiveClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LiveClassesTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_schedules_a_live_class_and_students_can_join_at_start_time(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 08:00:00', 'UTC'));
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $otherStudent = User::factory()->create(['role' => 'student']);
        $class = AcademicClass::create(['name' => 'Class 5', 'grade_number' => 5, 'is_active' => true]);
        $subject = Subject::create(['name' => 'Mathematics', 'slug' => 'mathematics', 'is_active' => true]);
        $classSubject = $class->classSubjects()->create(['subject_id' => $subject->id]);
        $demo = DemoVideo::create(['user_id' => $teacher->id, 'title' => 'Fractions demo', 'file_path' => 'demo-videos/fractions.mp4']);
        $demo->forceFill(['review_status' => DemoVideo::APPROVED])->save();
        $demo->subscriptions()->create(['student_id' => $student->id]);
        $schedule = [
            'class_id' => $class->id,
            'class_subject_id' => $classSubject->id,
            'topic' => 'Equivalent fractions',
            'starts_at' => '2026-11-30T15:00',
            'duration' => 45,
            'meeting_url' => 'https://example.com/meeting/fractions',
            'demo_video_id' => $demo->id,
            'subscriber_ids' => [$student->id],
        ];

        $this->actingAs($student)->post(route('teacher.live-classes.store'), $schedule)->assertForbidden();
        $this->actingAs($teacher)->get(route('teacher.live-classes.index'))->assertOk()->assertSee('Schedule class');
        $subscriberList = route('teacher.live-classes.subscribers', $demo);
        $this->getJson($subscriberList)->assertExactJson([['id' => $student->id, 'name' => $student->name]]);
        $this->post(route('teacher.live-classes.store'), array_replace($schedule, ['starts_at' => '2026-11-30T12:00']))
            ->assertSessionHasErrors('starts_at');
        $this->post(route('teacher.live-classes.store'), array_replace($schedule, ['invite_emails' => $otherTeacher->email]))
            ->assertSessionHasErrors('invite_emails');
        $this->post(route('teacher.live-classes.store'), array_replace($schedule, ['subscriber_ids' => [$otherStudent->id]]))
            ->assertSessionHasErrors('subscriber_ids');
        $this->assertDatabaseCount('live_classes', 0);
        $this->post(route('teacher.live-classes.store'), $schedule)
            ->assertRedirect(route('teacher.live-classes.index'))->assertSessionHasNoErrors();

        $session = LiveClass::sole();
        $this->assertSame('2026-11-30 09:30:00', $session->starts_at->toDateTimeString());
        $this->assertSame('2026-11-30 10:15:00', $session->ends_at->toDateTimeString());
        $roster = route('teacher.live-classes.students.update', $session);
        $studentJoin = route('student.live-classes.join', $session);
        $teacherJoin = route('teacher.live-classes.join', $session);
        $reschedule = route('teacher.live-classes.reschedule', $session);
        $cancel = route('teacher.live-classes.cancel', $session);

        $this->patch($reschedule, ['new_start' => '2026-11-30T15:05', 'new_duration' => 45])->assertSessionHasNoErrors();
        $this->assertSame('2026-11-30 09:35:00', $session->refresh()->starts_at->toDateTimeString());

        $this->get(route('teacher.live-classes.index'))->assertOk()->assertSee($teacherJoin)->assertDontSee($schedule['meeting_url']);
        $this->get(route('teacher.dashboard'))->assertOk()
            ->assertSee($teacherJoin)->assertSee('1 student invited')->assertDontSee($schedule['meeting_url']);
        $this->get($teacherJoin)->assertRedirect($schedule['meeting_url']);
        $this->actingAs($otherTeacher)->get(route('teacher.live-classes.index'))->assertOk()->assertDontSee($schedule['topic']);
        $this->getJson($subscriberList)->assertNotFound();
        $this->patch($cancel)->assertNotFound();
        $this->get(route('teacher.dashboard'))->assertOk()->assertDontSee($schedule['topic']);
        $this->patch($roster, ['student_emails' => $otherStudent->email])->assertNotFound();
        $this->get($teacherJoin)->assertNotFound();
        $this->actingAs($student)->get(route('student.live-classes.index'))->assertOk()
            ->assertSee($schedule['topic'])->assertDontSee($schedule['meeting_url']);
        $this->get(route('student.dashboard'))->assertOk()
            ->assertSee($schedule['topic'])->assertDontSee($studentJoin);
        $this->get($studentJoin)->assertNotFound();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Live class schedule')
            ->assertSee($schedule['topic'])
            ->assertDontSee($schedule['meeting_url']);
        $adminJoin = route('admin.live-classes.join', $session);
        $this->get(route('admin.live-classes.index'))->assertOk()->assertSee($adminJoin)->assertDontSee($schedule['meeting_url']);
        $this->get($adminJoin)->assertRedirect($schedule['meeting_url']);

        $this->travel(90)->minutes();
        $this->actingAs($student)->get($studentJoin)->assertNotFound();
        $this->travel(5)->minutes();
        $this->actingAs($student)->get(route('student.live-classes.index'))->assertOk()
            ->assertSee('Join class')->assertSee($studentJoin)->assertDontSee($schedule['meeting_url']);
        $this->get(route('student.dashboard'))->assertOk()->assertSee($studentJoin);
        $this->get($studentJoin)->assertRedirect($schedule['meeting_url']);
        $this->actingAs($otherStudent)->get(route('student.live-classes.index'))->assertOk()->assertDontSee($schedule['topic']);
        $this->get(route('student.dashboard'))->assertOk()->assertDontSee($schedule['topic']);
        $this->get($studentJoin)->assertNotFound();
        $this->actingAs($teacher)->patch($roster, ['student_emails' => ''])->assertSessionHasNoErrors();
        $this->actingAs($student)->get($studentJoin)->assertNotFound();
        $this->actingAs($teacher)->patch($roster, ['student_emails' => $student->email])->assertSessionHasNoErrors();
        $this->patch($cancel)->assertSessionHasNoErrors();
        $this->assertNotNull($session->refresh()->cancelled_at);
        $this->actingAs($student)->get(route('student.live-classes.index'))->assertOk()->assertDontSee($schedule['topic']);
        $this->get($studentJoin)->assertNotFound();
        $this->get($adminJoin)->assertForbidden();
        $this->actingAs($admin)->get(route('admin.live-classes.index'))->assertOk()
            ->assertSee($schedule['topic'])->assertSee('Cancelled')->assertDontSee($adminJoin);
        $this->get($adminJoin)->assertNotFound();
    }
}
