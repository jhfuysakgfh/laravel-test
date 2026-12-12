<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\LiveClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveClassContactAlertsTest extends TestCase
{
    use RefreshDatabase;

    public function test_connected_caption_feeds_flag_teacher_segments_for_the_teacher_and_admin(): void
    {
        $this->freezeTime();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $admin = User::factory()->create(['role' => 'admin']);
        $subject = Subject::create(['name' => 'Math', 'slug' => 'math', 'is_active' => true]);
        $class = AcademicClass::create(['name' => 'Class 5', 'grade_number' => 5, 'is_active' => true]);
        $offering = $class->classSubjects()->create(['subject_id' => $subject->id]);

        foreach ([
            'zoom' => 'https://school.zoom.us/j/100',
            'google-meet' => 'https://meet.google.com/abc-defg-hij',
            'teams' => 'https://teams.microsoft.com/l/meetup-join/100',
        ] as $provider => $meeting) {
            $session = LiveClass::create([
                'teacher_id' => $teacher->id,
                'class_subject_id' => $offering->id,
                'topic' => 'Fractions',
                'meeting_url' => $meeting,
                'starts_at' => now()->subMinute(),
                'ends_at' => now()->addMinutes(20),
            ]);
            config(['class-moderation.tokens.'.$provider => 'test-token-'.$provider]);
            $url = "/api/class-moderation/{$provider}/{$session->id}/captions";
            $data = [
                'segment_id' => 'segment-1',
                'teacher_id' => $teacher->id,
                'text' => 'Call me at nine eight seven six five four three two one zero',
            ];
            $headers = ['Authorization' => 'Bearer test-token-'.$provider];
            $this->postJson($url, $data)->assertUnauthorized();
            $this->postJson($url, array_replace($data, ['teacher_id' => $otherTeacher->id]), $headers)->assertNotFound();
            $this->postJson($url, array_replace($data, ['segment_id' => 'lesson', 'text' => 'Open your textbook.']), $headers)->assertNoContent();
            $this->postJson($url, $data, $headers)->assertNoContent();
            $this->postJson($url, $data, $headers)->assertNoContent();
        }

        $this->assertDatabaseCount('live_class_contact_alerts', 3);
        $this->actingAs($teacher)->getJson(route('teacher.live-class-contact-alerts'))->assertOk()
            ->assertJsonCount(3, 'alerts')->assertJsonPath('alerts.0.category', 'spoken phone-like number')
            ->assertJsonMissingPath('alerts.0.text');
        $this->actingAs($otherTeacher)->getJson(route('teacher.live-class-contact-alerts'))->assertOk()->assertJsonCount(0, 'alerts');
        $this->actingAs($admin)->getJson(route('admin.live-class-contact-alerts'))->assertOk()->assertJsonCount(3, 'alerts');
        $this->actingAs($student)->getJson(route('admin.live-class-contact-alerts'))->assertForbidden();
    }
}
