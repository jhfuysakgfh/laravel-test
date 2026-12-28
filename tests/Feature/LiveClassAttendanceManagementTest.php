<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\LiveClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LiveClassAttendanceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_teachers_and_admins_can_review_the_invited_roster_and_check_in_times(): void
    {
        $this->travelTo(Carbon::parse('2026-12-28 10:07:00', 'UTC'));
        $teacher = User::factory()->create(['role' => 'teacher']);
        $present = User::factory()->create(['role' => 'student', 'name' => 'Checked In Student']);
        $absent = User::factory()->create(['role' => 'student', 'name' => 'No Check In Student']);
        $class = AcademicClass::create(['name' => 'Class 5', 'grade_number' => 5, 'is_active' => true]);
        $subject = Subject::create(['name' => 'Maths', 'slug' => 'maths', 'is_active' => true]);
        $offering = $class->classSubjects()->create(['subject_id' => $subject->id]);
        $session = LiveClass::create([
            'teacher_id' => $teacher->id, 'class_subject_id' => $offering->id,
            'topic' => 'Fractions', 'meeting_url' => 'https://example.test/meeting',
            'starts_at' => now()->subMinutes(7), 'ends_at' => now()->addMinutes(30),
        ]);
        $session->students()->attach([$present->id, $absent->id]);

        $this->actingAs($present)->post(route('student.live-classes.attendance', [$session, 'first']))
            ->assertRedirect()->assertSessionHas('success', 'Attendance recorded.');
        $this->assertDatabaseHas('live_class_attendance', [
            'live_class_id' => $session->id, 'student_id' => $present->id,
        ]);

        $this->actingAs($teacher)->get(route('teacher.live-classes.index'))->assertOk()
            ->assertSee('Attendance roster (1/2 checked in)')
            ->assertSee('Checked In Student')->assertSee('No Check In Student')
            ->assertSee('not recorded');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.live-classes.index'))->assertOk()
            ->assertSee('Attendance (1/2 checked in)')
            ->assertSee('Checked In Student')->assertSee('No Check In Student');
    }
}
