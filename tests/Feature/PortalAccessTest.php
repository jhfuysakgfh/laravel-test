<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PortalAccessTest extends TestCase
{
    use RefreshDatabase;

    private const ROLES = ['admin', 'teacher', 'student'];

    public function test_all_portal_routes_require_web_authentication_and_the_matching_role(): void
    {
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            $role = explode('/', $uri)[0];
            if (!in_array($role, self::ROLES, true) ||
                in_array($uri, ["$role/login", 'teacher/register', 'student/register'], true)) {
                continue;
            }

            $this->assertContains('auth:web', $route->gatherMiddleware(), $uri);
            $this->assertContains("portal:$role", $route->gatherMiddleware(), $uri);
        }
    }

    public function test_guests_are_stopped_before_private_records_are_loaded(): void
    {
        foreach (self::ROLES as $role) {
            foreach (['', '/dashboard', '/notes/999999/download', '/marketplace', '/notifications'] as $path) {
                $this->get("/$role$path")->assertRedirectToRoute("$role.login");
                $this->getJson("/$role$path")->assertUnauthorized();
            }
            $this->patchJson("/$role/notifications/read-all")->assertUnauthorized();
        }
        $this->getJson('/api/student')->assertUnauthorized();
    }

    public function test_each_portal_requires_its_own_role_and_protected_pages_are_not_cached(): void
    {
        foreach (self::ROLES as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get("/$role")->assertRedirectToRoute("$role.dashboard");
            $response = $this->get("/$role/notifications")->assertOk();
            $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
            foreach (array_diff(self::ROLES, [$role]) as $other) {
                $this->get("/$other")->assertForbidden();
                $this->get("/$other/dashboard")->assertForbidden();
                $this->get("/$other/notes/999999/download")->assertForbidden();
                $this->patchJson("/$other/notifications/read-all")->assertForbidden();
            }
            $this->post("/$role/logout")->assertRedirectToRoute("$role.login");
            $this->get("/$role/dashboard")->assertRedirectToRoute("$role.login");
        }
    }

    public function test_student_login_does_not_follow_an_admin_destination(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $this->get('/admin/dashboard')->assertRedirectToRoute('admin.login');
        $this->post('/student/login', ['identifier' => $student->email, 'password' => 'password'])
            ->assertRedirectToRoute('student.dashboard');
    }
}
