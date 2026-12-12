<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_account_creation_has_been_removed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertDontSee('Add teacher')->assertDontSee('Add student')->assertDontSee('Create account');
        $this->get('/admin/accounts')->assertNotFound();
        $this->post('/admin/accounts')->assertNotFound();
    }

    public function test_only_admins_can_browse_and_search_the_role_directories(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create(['role' => 'teacher', 'name' => 'Asha Rao', 'email' => 'asha@example.test']);
        $student = User::factory()->create(['role' => 'student', 'name' => 'Ravi Patel', 'email' => 'ravi@example.test']);
        $teachers = route('admin.teachers.index');
        $students = route('admin.students.index');

        $this->get($teachers)->assertRedirectToRoute('admin.login');
        $this->actingAs($teacher)->get($students)->assertForbidden();
        $this->actingAs($student)->get($teachers)->assertForbidden();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee($teachers)->assertSee($students);
        $this->get($teachers)->assertOk()->assertSee($teacher->name)->assertSee($teacher->email)->assertDontSee($student->email);
        $this->get($students)->assertOk()->assertSee($student->name)->assertSee($student->email)->assertDontSee($teacher->email);
        $this->get(route('admin.teachers.index', ['q' => 'ASHA@']))->assertOk()->assertSee($teacher->name);
        $this->get(route('admin.students.index', ['q' => '%']))->assertOk()->assertSee('No accounts match your search.');
    }
}
