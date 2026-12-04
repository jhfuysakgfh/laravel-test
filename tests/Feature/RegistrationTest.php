<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public static function portalRoles(): array
    {
        return [['student'], ['teacher']];
    }

    #[DataProvider('portalRoles')]
    public function test_signup_assigns_the_portal_role_and_signs_in_the_account(string $role): void
    {
        AcademicClass::create(['name' => 'Class 1', 'grade_number' => 1, 'is_active' => true]);
        $class = AcademicClass::create(['name' => 'Class 5', 'grade_number' => 5, 'is_active' => true]);
        $subject = Subject::create(['name' => 'Mathematics', 'slug' => 'mathematics', 'is_active' => true]);
        $classSubject = $class->classSubjects()->create(['subject_id' => $subject->id]);
        User::factory()->create(['name' => 'Mathematics Teacher', 'role' => 'teacher', 'teaching_subject_id' => $subject->id]);
        $form = route('register', ['role' => $role]);
        $this->get(route($role.'.login'))
            ->assertOk()->assertSee($form);
        $this->get(route($role.'.register'))
            ->assertRedirect($form);
        $this->get($form)
            ->assertOk()->assertSee(route('register.submit'))
            ->assertSee('novalidate', false)
            ->assertSee('value="'.$role.'" checked', false);

        $this->from($form)->post(route('register.submit'), ['role' => $role])
            ->assertRedirect($form)->assertSessionHasErrors($role === 'student'
                ? ['name', 'email', 'password', 'preferred_class_id']
                : ['name', 'email', 'password']);

        $this->post(route('register.submit', ['accountRole' => 'admin']), [
            'name' => 'New User',
            'email' => 'new@example.test',
            'password' => 'test-password',
            'password_confirmation' => 'test-password',
            'role' => $role,
            'preferred_class_id' => $class->id,
            'preferred_class_subject_id' => $classSubject->id,
            'teaching_subject_id' => $subject->id,
        ])->assertRedirect(route($role.'.dashboard'));

        $user = User::where('email', 'new@example.test')->sole();
        $this->assertSame($role, $user->role);
        $this->assertEquals($role === 'student' ? $class->id : null, $user->preferred_class_id);
        $this->assertEquals($role === 'student' ? $classSubject->id : null, $user->preferred_class_subject_id);
        $this->assertEquals($role === 'teacher' ? $subject->id : null, $user->teaching_subject_id);
        $this->assertTrue(Hash::check('test-password', $user->password));
        $this->assertAuthenticatedAs($user);
        $dashboard = $this->get(route($role.'.dashboard'))->assertOk();
        if ($role === 'student') {
            $dashboard->assertViewHas('selectedClass', fn ($selected) => $selected->is($class))
                ->assertViewHas('preferredSubject', fn ($selected) => $selected->is($classSubject))
                ->assertSee('Mathematics Teacher');
        } else {
            $dashboard->assertSee('data-preferred-subject="'.$subject->id.'"', false);
        }
    }

    public function test_the_subject_must_belong_to_the_student_selected_class(): void
    {
        $firstClass = AcademicClass::create(['name' => 'Class 1', 'grade_number' => 1, 'is_active' => true]);
        $secondClass = AcademicClass::create(['name' => 'Class 2', 'grade_number' => 2, 'is_active' => true]);
        $subject = Subject::create(['name' => 'Mathematics', 'slug' => 'mathematics', 'is_active' => true]);
        $offering = $secondClass->classSubjects()->create(['subject_id' => $subject->id]);

        $this->post(route('register.submit'), [
            'role' => 'student',
            'name' => 'New Student',
            'email' => 'student@example.test',
            'password' => 'test-password',
            'password_confirmation' => 'test-password',
            'preferred_class_id' => $firstClass->id,
            'preferred_class_subject_id' => $offering->id,
        ])->assertSessionHasErrors('preferred_class_subject_id');
        $this->assertGuest();
    }

    public function test_signup_rejects_existing_email_and_mismatched_confirmation(): void
    {
        $existing = User::factory()->create(['role' => 'teacher']);

        $this->from(route('register'))->post(route('register.submit'), [
            'name' => 'New Student',
            'email' => $existing->email,
            'password' => 'test-password',
            'password_confirmation' => 'wrong-password',
            'role' => 'admin',
        ])->assertRedirect(route('register'))->assertSessionHasErrors(['email', 'password', 'role']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }
}
