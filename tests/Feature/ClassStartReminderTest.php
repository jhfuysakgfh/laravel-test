<?php

namespace Tests\Feature;

use App\Models\DemoVideo;
use App\Models\PortalNotification;
use App\Models\User;
use App\Notifications\ClassStartsInOneWeek;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ClassStartReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_subscribers_receive_each_reminder_once(): void
    {
        Notification::fake();
        $this->travelTo(Carbon::parse('2027-02-15 09:00', 'Asia/Kolkata')->utc());
        $teacher = User::factory()->create(['role' => 'teacher', 'class_start_date' => '2027-02-22']);
        $student = User::factory()->create(['role' => 'student']);
        $expired = User::factory()->create(['role' => 'student']);
        User::factory()->create(['role' => 'student']);

        foreach (['Math', 'Science'] as $title) {
            $demo = DemoVideo::create(['title' => $title, 'user_id' => $teacher->id, 'file_path' => "$title.mp4"]);
            $demo->subscriptions()->create(['student_id' => $student->id]);
            $demo->subscriptions()->create(['student_id' => $expired->id])->forceFill(['expires_at' => now()])->save();
        }

        $this->artisan('classes:remind-starts')->assertSuccessful();
        $notice = PortalNotification::sole();
        $this->assertEquals($student->id, $notice->user_id);
        $this->assertStringContainsString('22 February 2027', $notice->body);
        $notice->delete();
        $this->artisan('classes:remind-starts')->assertSuccessful();
        $this->assertDatabaseCount('portal_notifications', 0);
        Notification::assertSentTo($student, ClassStartsInOneWeek::class,
            fn ($mail, $channels) => $channels === ['mail'] && $mail->toMail($student)->introLines === [$notice->body]);
        Notification::assertCount(1);

        Notification::fake();
        $this->travel(6)->days();
        $this->artisan('classes:remind-starts')->assertSuccessful();
        $this->artisan('classes:remind-starts')->assertSuccessful();
        $this->assertSame('Classes start tomorrow', PortalNotification::sole()->title);
        $this->assertEquals($student->id, PortalNotification::sole()->user_id);
        Notification::assertNothingSent();
    }

    public function test_prepaid_batch_is_included_only_for_month_end_starts(): void
    {
        Notification::fake();
        $this->travelTo(Carbon::parse('2027-01-17 09:00', 'Asia/Kolkata')->utc());
        $teacher = User::factory()->create(['role' => 'teacher', 'class_start_date' => '2027-01-24']);
        $student = User::factory()->create(['role' => 'student']);
        $curriculum = DB::table('curricula')->insertGetId([
            'board' => 'CBSE', 'grade' => 5, 'subject' => 'Math', 'academic_session' => '2026-27',
            'version' => 1, 'source_url' => 'https://example.com', 'syllabus' => 'Math',
        ]);
        $course = DB::table('marketplace_courses')->insertGetId([
            'teacher_id' => $teacher->id, 'curriculum_id' => $curriculum, 'title' => 'Math',
            'description' => 'Math', 'language' => 'Hindi', 'coverage' => 'Full', 'monthly_paise' => 10000,
            'status' => 'approved',
        ]);
        $batch = DB::table('course_batches')->insertGetId([
            'course_id' => $course, 'name' => 'Math', 'starts_on' => '2027-01-24', 'ends_on' => '2027-03-01',
        ]);
        DB::table('batch_subscriptions')->insert([
            'student_id' => $student->id, 'batch_id' => $batch,
            'starts_at' => '2027-01-24 00:00:00', 'expires_at' => '2027-02-24 00:00:00',
        ]);
        $this->artisan('classes:remind-starts')->assertSuccessful();
        Notification::assertNothingSent();
        $this->assertDatabaseCount('portal_notifications', 0);

        $teacher->forceFill(['class_start_date' => '2027-01-25'])->save();
        $this->travel(1)->day();
        $this->artisan('classes:remind-starts')->assertSuccessful();
        Notification::assertSentTo($student, ClassStartsInOneWeek::class);
        $this->assertEquals($student->id, PortalNotification::sole()->user_id);
    }
}
