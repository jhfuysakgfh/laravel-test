<?php

namespace Tests\Feature;

use App\Models\ClassSubject;
use App\Models\User;
use Database\Seeders\AcademicClassSeeder;
use Database\Seeders\AcademicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CurriculumAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_deployment_seeder_populates_class_pickers(): void
    {
        $this->seed(AcademicClassSeeder::class);
        $this->seed(AcademicClassSeeder::class);

        $classes = array_map(fn ($grade) => 'Class '.$grade, range(1, 12));
        $this->assertDatabaseCount('tbl_classes', 12);
        $this->assertDatabaseCount('tbl_class_subjects', 48);
        $this->get(route('register', ['role' => 'student']))->assertOk()->assertSeeInOrder($classes);

        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->get(route('student.dashboard'))->assertOk()->assertSee('No active class is assigned')->assertDontSee('Class 1');

        $eight = ClassSubject::whereHas('academicClass', fn ($q) => $q->where('grade_number', 8))->firstOrFail();
        $nine = ClassSubject::whereHas('academicClass', fn ($q) => $q->where('grade_number', 9))->firstOrFail();
        $student = User::factory()->create(['role' => 'student', 'preferred_class_id' => $eight->class_id]);
        $this->actingAs($student)->get(route('student.dashboard', ['class_id' => $nine->class_id]))
            ->assertOk()->assertSee('Subjects in Class 8')->assertDontSee('Class 9')->assertDontSee('Choose a class');
        $this->get(route('student.subjects.chapters', $eight))->assertOk();
        $this->get(route('student.subjects.chapters', $nine))->assertNotFound();

        $this->actingAs(User::factory()->create(['role' => 'teacher']));
        foreach (['teacher.dashboard', 'teacher.notes.index'] as $route) {
            $this->get(route($route))->assertOk()->assertSeeInOrder($classes)
                ->assertSee('Mathematics');
        }
    }

    public static function nonAdminRoles(): array
    {
        return [['student'], ['teacher']];
    }

    #[DataProvider('nonAdminRoles')]
    public function test_non_admin_tokens_cannot_write_curriculum(string $role): void
    {
        if ($role === 'student') {
            $token = $this->postJson('/api/register', [
                'board' => 'CBSE',
                'name' => 'Student',
                'email' => 'student@example.test',
                'email_code' => $this->signupCode('student@example.test', '/api/register/code'),
                'password' => 'test-password',
                'password_confirmation' => 'test-password',
            ])->assertCreated()->json('token');
        } else {
            $teacher = User::factory()->create(['role' => 'teacher']);
            $token = $teacher->createToken('test')->plainTextToken;
        }

        $this->withToken($token);

        foreach (['chapters', 'lessons', 'lesson-contents'] as $resource) {
            $this->postJson("/api/{$resource}")->assertForbidden();
            $this->putJson("/api/{$resource}/1")->assertForbidden();
            $this->patchJson("/api/{$resource}/1")->assertForbidden();
            $this->deleteJson("/api/{$resource}/1")->assertForbidden();
        }
    }

    public function test_admin_token_can_create_publish_edit_and_delete_curriculum(): void
    {
        $this->seed(AcademicSeeder::class);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->withToken($admin->createToken('test')->plainTextToken);

        $chapterId = $this->postJson('/api/chapters', [
            'class_subject_id' => ClassSubject::query()->value('id'),
            'title' => 'Fractions',
            'chapter_number' => 1,
        ])->assertCreated()->json('data.id');

        $lessonId = $this->postJson('/api/lessons', [
            'chapter_id' => $chapterId,
            'title' => 'Halves',
            'lesson_number' => 1,
        ])->assertCreated()->json('data.id');

        $contentId = $this->postJson('/api/lesson-contents', [
            'lesson_id' => $lessonId,
            'language' => 'en',
            'content' => 'A half is one of two equal parts.',
        ])->assertCreated()->json('data.id');

        $this->patchJson("/api/chapters/{$chapterId}", ['is_published' => true])
            ->assertOk()->assertJsonPath('data.is_published', true);
        $this->putJson("/api/lessons/{$lessonId}", ['is_published' => true])
            ->assertOk()->assertJsonPath('data.is_published', true);
        $this->patchJson("/api/lesson-contents/{$contentId}", ['content' => 'An updated definition.'])
            ->assertOk()->assertJsonPath('data.content', 'An updated definition.');

        $this->deleteJson("/api/lesson-contents/{$contentId}")->assertOk();
        $this->deleteJson("/api/lessons/{$lessonId}")->assertOk();
        $this->deleteJson("/api/chapters/{$chapterId}")->assertOk();
        $this->assertDatabaseMissing('tbl_chapters', ['id' => $chapterId]);
        $this->assertDatabaseMissing('tbl_lessons', ['id' => $lessonId]);
        $this->assertDatabaseMissing('tbl_lesson_contents', ['id' => $contentId]);
    }

    public function test_development_routes_are_absent_outside_local_environment(): void
    {
        $this->assertNotContains('payment-test/{id}', array_map(
            fn ($route) => $route->uri(),
            app('router')->getRoutes()->getRoutes(),
        ));

        foreach (['/test', '/api/hello', '/api/test-request'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }

    public function test_razorpay_routes_are_disabled_for_the_pilot_by_default(): void
    {
        foreach (['/api/payments/create-order', '/api/payments/verify', '/api/razorpay/webhook'] as $path) {
            $this->postJson($path)->assertNotFound();
        }
    }
}
