<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_an_account_that_signs_in_as_a_student(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $password = 'Student-example-123!';
        $email = 'student-account@example.test';

        $this->get(route('admin.accounts.create'))->assertRedirect(route('admin.login'));
        $this->actingAs($admin)->get(route('admin.accounts.create'))->assertOk()
            ->assertSee('Create an account')->assertSee('Choose a role');
        $this->from(route('admin.accounts.create'))->post(route('admin.accounts.store'), [
            'name' => 'Privileged Account',
            'email' => 'privileged@example.test',
            'password' => $password,
            'password_confirmation' => $password,
            'role' => 'admin',
        ])->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'privileged@example.test']);

        $this->post(route('admin.accounts.store'), [
            'name' => 'Test Student',
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
            'role' => 'student',
        ])->assertRedirect(route('admin.accounts.create', ['role' => 'student']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => $email, 'role' => 'student']);

        $this->post(route('admin.logout'));
        $this->post(route('student.login.submit'), compact('email', 'password'))
            ->assertRedirect(route('student.dashboard'));
        $this->get(route('student.dashboard'))->assertOk();
        $this->post(route('admin.accounts.store'))->assertForbidden();
    }
}
