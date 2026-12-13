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
        $form = route('register', ['role' => $role]);
        $this->get(route($role.'.login'))
            ->assertOk()->assertSee($form);
        $this->get(route($role.'.register'))
            ->assertRedirect($form);
        $this->get($form)
            ->assertOk()->assertSee(route('register.submit'))
            ->assertSee('novalidate', false)
            ->assertSee('name="preferred_class_id"', false)
            ->assertSee('Class 5')
            ->assertDontSee('name="preferred_class_subject_id"', false)
            ->assertDontSee('name="teaching_subject_ids[]"', false)
            ->assertSee('value="'.$role.'" checked', false);

        $this->from($form)->post(route('register.submit'), ['role' => $role])
            ->assertRedirect($form)->assertSessionHasErrors($role === 'student'
                ? ['name', 'email', 'password', 'preferred_class_id']
                : ['name', 'email', 'password']);

        $this->post(route('register.submit', ['accountRole' => 'admin']), [
            'name' => 'New User',
            'email' => 'new@example.test',
            'email_code' => $this->signupCode('new@example.test'),
            'password' => 'Test@123',
            'password_confirmation' => 'Test@123',
            'role' => $role,
            'preferred_class_id' => $class->id,
            'preferred_class_subject_id' => $classSubject->id,
            'teaching_subject_id' => $subject->id,
            'teaching_subject_ids' => [$subject->id],
        ])->assertRedirect(route($role.'.dashboard'));

        $user = User::where('email', 'new@example.test')->sole();
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame($role, $user->role);
        $this->assertEquals($role === 'student' ? $class->id : null, $user->preferred_class_id);
        $this->assertNull($user->preferred_class_subject_id);
        $this->assertNull($user->teaching_subject_id);
        $this->assertFalse($user->teachingSubjects()->exists());
        $this->assertTrue(Hash::check('Test@123', $user->password));
        $this->assertAuthenticatedAs($user);
        $dashboard = $this->get(route($role.'.dashboard'))->assertOk();
        if ($role === 'student') {
            $dashboard->assertViewHas('selectedClass', fn ($selected) => $selected->is($class));
        }

        $this->post(route($role.'.logout'))->assertRedirect(route($role.'.login'));
        $this->post(route($role.'.login.submit'), [
            'identifier' => $user->email,
            'password' => 'Test@123',
        ])->assertRedirect(route($role.'.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_existing_subject_preferences_still_match_teachers_on_the_student_dashboard(): void
    {
        $math = Subject::create(['name' => 'Mathematics', 'slug' => 'mathematics', 'is_active' => true]);
        $science = Subject::create(['name' => 'Science', 'slug' => 'science', 'is_active' => true]);
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'name' => 'Science Teacher',
            'teaching_subject_id' => $math->id,
        ]);
        $teacher->teachingSubjects()->attach([$math->id, $science->id]);

        $class = AcademicClass::create(['name' => 'Class 5', 'grade_number' => 5, 'is_active' => true]);
        $offering = $class->classSubjects()->create(['subject_id' => $science->id]);
        $student = User::factory()->create([
            'role' => 'student',
            'preferred_class_id' => $class->id,
            'preferred_class_subject_id' => $offering->id,
        ]);

        $this->actingAs($student)->get(route('student.dashboard'))->assertOk()->assertSee('Science Teacher');
    }

    public function test_signup_rejects_existing_email_and_mismatched_confirmation(): void
    {
        $existing = User::factory()->create(['role' => 'teacher']);

        $this->from(route('register'))->post(route('register.submit'), [
            'name' => 'New Student',
            'email' => $existing->email,
            'password' => 'Test@123',
            'password_confirmation' => 'wrong-password',
            'role' => 'admin',
        ])->assertRedirect(route('register'))->assertSessionHasErrors(['email', 'password', 'role']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }
}
