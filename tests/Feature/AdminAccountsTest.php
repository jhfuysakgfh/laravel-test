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
}
