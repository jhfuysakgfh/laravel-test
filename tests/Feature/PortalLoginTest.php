<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PortalLoginTest extends TestCase
{
    use RefreshDatabase;

    public static function roles(): array
    {
        return [['student'], ['teacher'], ['admin']];
    }

    #[DataProvider('roles')]
    public function test_users_sign_in_and_out_with_their_password(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        $login = route($role.'.login');
        $submit = route($role.'.login.submit');

        $this->get($login)->assertOk()->assertSee('novalidate', false)
            ->assertSee('name="password"', false)->assertDontSee('Send sign-in code');
        $this->from($login)->post($submit)->assertSessionHasErrors(['identifier', 'password']);
        $this->post($submit, ['identifier' => $user->email, 'password' => 'incorrect'])
            ->assertSessionHasErrors('identifier');
        $this->assertGuest();

        $this->post($submit, ['identifier' => $user->email, 'password' => 'password'])
            ->assertRedirect(route($role.'.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->post(route($role.'.logout'))->assertRedirect($login);
        $this->assertGuest();
        $this->post('/'.$role.'/login/verify', ['code' => '123456'])->assertNotFound();
    }

    public function test_linked_mobile_number_can_sign_in_with_a_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'sign_in_phone' => '+12025550123']);
        $this->post(route('admin.login.submit'), ['identifier' => '+1 (202) 555-0123', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_an_account_cannot_sign_in_to_another_roles_portal(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $this->from(route('admin.login'))->post(route('admin.login.submit'), [
            'identifier' => $student->email,
            'password' => 'password',
        ])->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_repeated_failed_sign_ins_are_limited(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $submit = route('admin.login.submit');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post($submit, ['identifier' => $admin->email, 'password' => 'incorrect'])
                ->assertSessionHasErrors('identifier');
        }

        $this->post($submit, ['identifier' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors(['identifier' => 'Too many sign-in attempts. Try again in a minute.']);
        $this->assertGuest();
    }
}
