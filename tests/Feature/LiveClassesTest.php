<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\DemoVideo;
use App\Models\LiveClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LiveClassesTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_schedules_a_live_class_and_students_can_join_at_start_time(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 08:00:00', 'UTC'));
        $disk = Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $otherStudent = User::factory()->create(['role' => 'student']);
        $class = AcademicClass::create(['name' => 'Class 5', 'grade_number' => 5, 'is_active' => true]);
        $subject = Subject::create(['name' => 'Mathematics', 'slug' => 'mathematics', 'is_active' => true]);
        $classSubject = $class->classSubjects()->create(['subject_id' => $subject->id]);
        $additionalClass = AcademicClass::create(['name' => 'Class 6', 'grade_number' => 6, 'is_active' => true]);
        $student->forceFill(['preferred_class_id' => $additionalClass->id])->save();
        $additionalOffering = $additionalClass->classSubjects()->create(['subject_id' => $subject->id]);
        $demo = DemoVideo::create([
            'user_id' => $teacher->id,
            'class_subject_id' => $classSubject->id,
            'title' => 'Fractions demo',
            'file_path' => 'demo-videos/fractions.mp4',
            'monthly_teaching_fee' => '450.00',
        ]);
        $olderDemo = DemoVideo::create(['user_id' => $teacher->id, 'title' => 'Older demo without a fee', 'file_path' => 'demo-videos/older.mp4']);
        $disk->put($demo->file_path, 'video fixture');
        $demo->additionalClassSubjects()->attach($additionalOffering);
        $olderDemo->forceFill(['review_status' => DemoVideo::APPROVED])->save();
        $demo->forceFill(['review_status' => DemoVideo::MANUAL_REVIEW])->save();
        $demo->subscriptions()->create(['student_id' => $student->id]);
        $schedule = [
            'topic' => 'Equivalent fractions',
            'starts_at' => '2026-11-30T15:00',
            'duration' => 45,
            'meeting_url' => 'https://example.com/meeting/fractions',
            'demo_video_id' => $demo->id,
            'class_subject_id' => $additionalOffering->id,
        ];

        $this->actingAs($student)->post(route('teacher.live-classes.store'), $schedule)->assertForbidden();
        $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk()
            ->assertSee('Live-class scheduling and the subscriber list become available')
            ->assertDontSee('Schedule a live class')->assertDontSee('View subscribers')
            ->assertDontSee($student->name);
        $this->get(route('teacher.live-classes.index'))->assertOk()->assertDontSee('Schedule class');
        $this->post(route('teacher.live-classes.store'), $schedule)->assertForbidden();

        $demo->forceFill(['review_status' => DemoVideo::APPROVED])->save();
        $unsubscribedDemo = DemoVideo::create([
            'user_id' => $teacher->id,
            'class_subject_id' => $classSubject->id,
            'title' => 'Demo without subscribers',
            'file_path' => 'demo-videos/unsubscribed.mp4',
            'monthly_teaching_fee' => '450.00',
        ]);
        $unsubscribedDemo->forceFill(['review_status' => DemoVideo::APPROVED])->save();
        $disk->put($unsubscribedDemo->file_path, 'video fixture');
        $this->get(route('teacher.dashboard'))->assertOk()
            ->assertSee('Schedule a live class')->assertSee('View subscribers')->assertSee($student->name);
        $this->get(route('teacher.live-classes.index'))->assertOk()->assertSee('Schedule class')
            ->assertSee('name="demo_video_id"', false)->assertSee($demo->title)->assertSee($unsubscribedDemo->title)
            ->assertDontSee($olderDemo->title)
            ->assertDontSee('name="class_id"', false)->assertSee('name="class_subject_id"', false)
            ->assertDontSee('name="invite_emails"', false);
        $this->post(route('teacher.live-classes.store'), array_replace($schedule, ['demo_video_id' => $olderDemo->id]))
            ->assertSessionHasErrors('demo_video_id');
        $this->post(route('teacher.live-classes.store'), array_replace($schedule, ['starts_at' => '2026-11-30T12:00']))
            ->assertSessionHasErrors('starts_at');
        $this->post(route('teacher.live-classes.store'), array_replace($schedule, ['demo_video_id' => $unsubscribedDemo->id]))
            ->assertSessionHasErrors('class_subject_id');
        $this->assertDatabaseCount('live_classes', 0);
        $this->post(route('teacher.live-classes.store'), $schedule)
            ->assertRedirect(route('teacher.live-classes.index'))->assertSessionHasNoErrors();

        $session = LiveClass::sole();
        $this->assertEquals($demo->id, $session->demo_video_id);
        $this->assertEquals($additionalOffering->id, $session->class_subject_id);
        $this->assertSame('2026-11-30 09:30:00', $session->starts_at->toDateTimeString());
        $this->assertSame('2026-11-30 10:15:00', $session->ends_at->toDateTimeString());
        $studentJoin = route('student.live-classes.join', $session);
        $teacherJoin = route('teacher.live-classes.join', $session);
        $reschedule = route('teacher.live-classes.reschedule', $session);
        $cancel = route('teacher.live-classes.cancel', $session);

        $this->patch($reschedule, ['new_start' => '2026-11-30T15:05', 'new_duration' => 45])->assertSessionHasNoErrors();
        $this->assertSame('2026-11-30 09:35:00', $session->refresh()->starts_at->toDateTimeString());

        $this->get(route('teacher.live-classes.index'))->assertOk()->assertSee($teacherJoin)->assertDontSee($schedule['meeting_url'])
            ->assertDontSee('Manage student access')->assertDontSee('Invite demo video subscribers');
        $this->get(route('teacher.dashboard'))->assertOk()
            ->assertSee($teacherJoin)->assertSee('1 subscriber')->assertDontSee($schedule['meeting_url']);
        $this->get($teacherJoin)->assertRedirect($schedule['meeting_url']);
        $this->actingAs($otherTeacher)->get(route('teacher.live-classes.index'))->assertOk()->assertDontSee($schedule['topic']);
        $this->patch($cancel)->assertNotFound();
        $this->get(route('teacher.dashboard'))->assertOk()->assertDontSee($schedule['topic']);
        $this->get($teacherJoin)->assertNotFound();
        $this->actingAs($student)->get(route('student.live-classes.index'))->assertOk()
            ->assertSee($schedule['topic'])->assertDontSee($schedule['meeting_url'])
            ->assertSee('href="'.route('student.live-classes.index').'">Refresh</a>', false);
        $this->get(route('student.class-chats.show', [$teacher->id, $additionalClass->id]))->assertOk();
        $this->get(route('student.dashboard'))->assertOk()
            ->assertSee($schedule['topic'])->assertSee('Live class updates')->assertSee('Rescheduled')->assertDontSee($studentJoin)
            ->assertSee('href="'.route('student.dashboard').'">Refresh</a>', false);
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
            ->assertSee('Join class')->assertSee($studentJoin)->assertDontSee($schedule['meeting_url'])
            ->assertDontSee('live-class-refresh');
        $this->get(route('student.dashboard'))->assertOk()->assertSee($studentJoin);
        $this->get($studentJoin)->assertRedirect($schedule['meeting_url']);
        $unsubscribedDemo->subscriptions()->create(['student_id' => $otherStudent->id]);
        $this->actingAs($otherStudent)->get(route('student.live-classes.index'))->assertOk()->assertDontSee($schedule['topic']);
        $this->get(route('student.dashboard'))->assertOk()->assertDontSee($schedule['topic']);
        $this->get($studentJoin)->assertNotFound();
        $demo->subscriptions()->create(['student_id' => $otherStudent->id]);
        $this->get($studentJoin)->assertRedirect($schedule['meeting_url']);
        $this->actingAs($teacher)->get(route('teacher.live-classes.index'))->assertOk()->assertSee('2 subscribers');
        $this->patch($cancel)->assertSessionHasNoErrors();
        $this->assertNotNull($session->refresh()->cancelled_at);
        $this->actingAs($student)->get(route('student.live-classes.index'))->assertOk()->assertDontSee($schedule['topic']);
        $this->get(route('student.dashboard'))->assertOk()->assertSee($schedule['topic'])->assertSee('Cancelled');
        $this->get($studentJoin)->assertNotFound();
        $this->get($adminJoin)->assertForbidden();
        $this->actingAs($admin)->get(route('admin.live-classes.index'))->assertOk()
            ->assertSee($schedule['topic'])->assertSee('Cancelled')->assertDontSee($adminJoin);
        $this->get($adminJoin)->assertNotFound();
    }
}
