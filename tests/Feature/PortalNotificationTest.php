<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\PortalNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_inboxes_are_private_and_manageable_for_every_role(): void
    {
        foreach (['admin', 'student', 'teacher'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $other = User::factory()->create(['role' => $role]);
            PortalNotification::deliver(User::whereKey($user->id), 'New update', 'Hello');
            PortalNotification::deliver(User::whereKey($other->id), 'Private message', 'Secret');
            $mine = PortalNotification::forUser($user)->firstOrFail();
            $theirs = PortalNotification::forUser($other)->firstOrFail();
            $url = "/$role/notifications";
            $this->actingAs($user)->get($url)->assertOk()->assertSee('1 unread')
                ->assertSee('New update')->assertDontSee('Secret');
            $this->patch("$url/$theirs->id", ['read' => 1])->assertNotFound();
            $this->delete("$url/$theirs->id")->assertNotFound();
            $this->patch("$url/read-all")->assertRedirect();
            $this->assertNull($theirs->refresh()->read_at);
            $this->get("$url?unread=1")->assertDontSee('New update')->assertSee('No unread notifications');
            $this->patch("$url/$mine->id", ['read' => 0])->assertRedirect();
            $this->assertNull($mine->refresh()->read_at);
            $this->delete("$url/$mine->id")->assertRedirect();
            $this->assertModelMissing($mine);
        }
    }

    public function test_only_admin_can_announce_to_a_selected_class(): void
    {
        $class = AcademicClass::create(['name' => 'Class 5', 'grade_number' => 5, 'is_active' => true]);
        $student = User::factory()->create(['role' => 'student', 'preferred_class_id' => $class->id]);
        User::factory()->create(['role' => 'student']);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $admin = User::factory()->create(['role' => 'admin']);
        $data = ['title' => 'Reminder', 'body' => 'Test tomorrow', 'audience' => 'class', 'class_id' => $class->id];
        $this->actingAs($teacher)->post('/admin/notifications', $data)->assertForbidden();
        $this->actingAs($admin)->post('/admin/notifications', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('portal_notifications', 1);
        $this->assertDatabaseHas('portal_notifications', ['user_id' => $student->id, 'title' => 'Reminder']);
    }
}
