<?php

namespace Tests\Feature;

use App\Models\StudentCurriculumRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentCurriculumRequestsTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_can_append_chapters_for_the_same_subject(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $page = route('student.curriculum-requests.index');
        $store = route('student.curriculum-requests.store');
        $request = [
            'curriculum' => 'CBSE Class 8',
            'subject' => 'Mathematics',
            'chapter' => 'Quadratic graphs',
            'additional_chapters' => ['Linear equations', ''],
        ];

        $this->actingAs($student)->from($page)->post($store, $request)
            ->assertSessionHasErrors('additional_chapters.1');
        $this->assertDatabaseCount('student_curriculum_requests', 0);
        $this->get($page)->assertOk()->assertSee('Add another chapter')
            ->assertDontSee('Add another subject')
            ->assertSee('name="additional_chapters[0]"', false)
            ->assertSee('value="Linear equations"', false);

        $request['additional_chapters'] = ['Linear equations'];
        $this->post($store, $request)->assertRedirect($page)
            ->assertSessionHas('success', 'Your 2 curriculum requests are visible to all teachers and admins.');

        $this->assertDatabaseCount('student_curriculum_requests', 2);
        $this->assertDatabaseHas('student_curriculum_requests', [
            'student_id' => $student->id,
            'curriculum' => 'CBSE Class 8',
            'subject' => 'Mathematics',
            'chapter' => 'Linear equations',
            'status' => 'pending',
        ]);
    }

    public function test_students_send_requests_and_can_see_admin_status_updates(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $otherStudent = User::factory()->create(['role' => 'student']);
        $admin = User::factory()->create(['role' => 'admin']);
        $studentPage = route('student.curriculum-requests.index');
        $adminPage = route('admin.student-curriculum-requests.index');

        $this->actingAs($student)->get($studentPage)->assertOk();
        $this->from($studentPage)->post(route('student.curriculum-requests.store'), [])
            ->assertSessionHasErrors(['curriculum', 'subject', 'chapter']);
        $this->post(route('student.curriculum-requests.store'), [
            'curriculum' => 'CBSE Class 8',
            'subject' => 'Mathematics',
            'chapter' => 'Quadratic graphs',
            'details' => 'Practice questions for homework.',
            'student_id' => $otherStudent->id,
            'status' => 'fulfilled',
        ])->assertRedirect($studentPage)->assertSessionHasNoErrors();

        $curriculumRequest = StudentCurriculumRequest::sole();
        $this->assertEquals($student->id, $curriculumRequest->student_id);
        $this->assertSame('pending', $curriculumRequest->status);
        $update = route('admin.student-curriculum-requests.update', $curriculumRequest);
        $this->patch($update, ['status' => 'fulfilled'])->assertForbidden();
        $this->actingAs($otherStudent)->get($studentPage)->assertOk()->assertDontSee('Quadratic graphs');
        $teacherPage = route('teacher.student-curriculum-requests.index');
        $this->get($teacherPage)->assertForbidden();
        foreach (['UP Board', 'CBSE'] as $board) {
            $teacher = User::factory()->create(['role' => 'teacher', 'board' => $board]);
            $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk()
                ->assertSee('Quadratic graphs')->assertSee($teacherPage);
            $this->get($teacherPage)->assertOk()->assertSee('Quadratic graphs')->assertSee('Pending')
                ->assertSee('Practice questions for homework.')->assertDontSee($student->name)
                ->assertDontSee($student->email)->assertDontSee('Update status');
            $this->patch($update, ['status' => 'fulfilled'])->assertForbidden();
        }

        $this->actingAs($admin)->get($adminPage)->assertOk()->assertSee('Quadratic graphs')
            ->assertSee('Practice questions for homework.')->assertSee($student->name);
        $this->from($adminPage)->patch($update, ['status' => 'invalid'])->assertSessionHasErrors('status');
        $this->from($adminPage)->patch($update, ['status' => 'fulfilled'])->assertRedirect($adminPage);

        $this->actingAs($student)->get($studentPage)->assertOk()
            ->assertSee('Quadratic graphs')->assertSee('Fulfilled');
    }
}
