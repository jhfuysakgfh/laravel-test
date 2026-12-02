<?php

namespace Tests\Feature;

use App\Jobs\ReviewDemoVideo;
use App\Models\AcademicClass;
use App\Models\DemoVideo;
use App\Models\Subject;
use App\Models\User;
use App\Services\DemoVideoQualityCheck;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoVideosTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_uploads_a_demo_video_and_student_can_play_it(): void
    {
        Storage::fake('local');
        Queue::fake();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $class = AcademicClass::create(['name' => 'Class 5', 'grade_number' => 5, 'is_active' => true]);
        $otherClass = AcademicClass::create(['name' => 'Class 6', 'grade_number' => 6, 'is_active' => true]);
        $subject = Subject::create(['name' => 'Mathematics', 'slug' => 'mathematics', 'is_active' => true]);
        $classSubject = $class->classSubjects()->create(['subject_id' => $subject->id]);

        $upload = [
            'title' => 'Introduction to fractions',
            'class_id' => $class->id,
            'class_subject_id' => $classSubject->id,
            'topic' => 'Equivalent fractions',
            'video' => UploadedFile::fake()->createWithContent('fractions.mp4', "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom")->size(52 * 1024),
        ];
        $this->actingAs($teacher)->from(route('teacher.demo-videos.index'))
            ->post(route('teacher.demo-videos.store'), array_replace($upload, ['class_id' => $otherClass->id]))
            ->assertSessionHasErrors('class_subject_id');
        $this->assertDatabaseCount('demo_videos', 0);
        $this->get(route('teacher.demo-videos.index'))->assertOk();
        $this->get(route('teacher.dashboard'))->assertOk()
            ->assertSee('Upload a note')
            ->assertSee(route('teacher.demo-videos.store', ['return_to' => 'dashboard']));
        $this->post(route('teacher.demo-videos.store', ['return_to' => 'dashboard']), $upload)
            ->assertRedirect(route('teacher.dashboard'))->assertSessionHasNoErrors();

        $video = DemoVideo::sole();
        $this->assertEquals($classSubject->id, $video->class_subject_id);
        $this->assertSame('Equivalent fractions', $video->topic);
        $this->assertSame($teacher->id, $video->user_id);
        Storage::disk('local')->assertExists($video->file_path);
        $this->get(route('teacher.demo-videos.index'))->assertOk()
            ->assertSee($video->title)
            ->assertSee('Class 5 · Mathematics · Equivalent fractions')
            ->assertSee('preload="metadata"', false);
        $playback = $this->get(route('teacher.demo-videos.play', $video), ['Range' => 'bytes=0-7'])
            ->assertStatus(206)
            ->assertHeader('Content-Range', 'bytes 0-7/24');
        ob_start();
        try {
            $playback->baseResponse->sendContent();
            $this->assertSame("\x00\x00\x00\x18ftyp", ob_get_contents());
        } finally {
            ob_end_clean();
        }
        $this->get(route('teacher.dashboard'))->assertOk()
            ->assertSee($video->title)
            ->assertSee('Pending review')
            ->assertSee(route('teacher.demo-videos.play', $video));

        $this->actingAs($otherTeacher)->get(route('teacher.demo-videos.index'))->assertOk()->assertDontSee($video->title);
        $this->get(route('teacher.dashboard'))->assertOk()->assertDontSee($video->title);
        $this->get(route('teacher.demo-videos.play', $video))->assertForbidden();
        $this->post(route('teacher.logout'));
        $this->get(route('student.demo-videos.play', $video))->assertRedirect(route('student.login'));

        Queue::assertPushed(ReviewDemoVideo::class, fn ($job) => $job->videoId === $video->id);
        $this->actingAs($student)->get(route('student.demo-videos.index'))->assertOk()->assertDontSee($video->title);
        $this->get(route('student.dashboard'))->assertOk()->assertDontSee($video->title);
        $this->get(route('student.demo-videos.play', $video))->assertNotFound();
        $this->post(route('student.demo-videos.subscribe', $video))->assertNotFound();

        $qualityCheck = $this->mock(DemoVideoQualityCheck::class);
        $qualityCheck->shouldReceive('rejectionReason')->once()->andReturnNull();
        (new ReviewDemoVideo($video->id))->handle($qualityCheck);
        $this->assertSame(DemoVideo::APPROVED, $video->refresh()->review_status);

        $this->actingAs($student)->get(route('student.demo-videos.index'))->assertOk()->assertSee($video->title);
        $this->get(route('student.dashboard'))->assertOk()
            ->assertSee($video->title)
            ->assertSee(route('student.demo-videos.play', $video))
            ->assertSee('Subscribe for free');
        $this->from(route('student.dashboard'))->post(route('student.demo-videos.subscribe', $video))
            ->assertRedirect(route('student.dashboard'))->assertSessionHas('success', 'You subscribed for free.');
        $this->post(route('student.demo-videos.subscribe', $video))
            ->assertSessionHas('success', 'You are already subscribed.');
        $this->assertDatabaseCount('demo_video_subscriptions', 1);
        $this->get(route('student.demo-videos.index'))->assertOk()
            ->assertSee('Subscribed')->assertDontSee('Subscribe for free');
        $unsubscribed = DemoVideo::create(['user_id' => $teacher->id, 'title' => 'Unsubscribed demo', 'file_path' => 'demo-videos/other.mp4']);
        $unsubscribed->forceFill(['review_status' => DemoVideo::APPROVED])->save();
        $this->get(route('student.demo-videos.index', ['filter' => 'subscribed']))->assertOk()
            ->assertSee($video->title)
            ->assertDontSee($unsubscribed->title);
        $this->get(route('student.demo-videos.play', $video), ['Range' => 'bytes=0-7'])
            ->assertStatus(206)
            ->assertHeader('Content-Type', 'video/mp4')
            ->assertHeader('Content-Range', 'bytes 0-7/24')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->post(route('teacher.demo-videos.store'))->assertForbidden();
        $this->actingAs($otherTeacher)->get(route('teacher.dashboard'))->assertOk()->assertDontSee($student->name);
        $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk()->assertSee($student->name);
    }

    public function test_rejected_video_stays_hidden_and_teacher_sees_the_reason(): void
    {
        Storage::fake('local')->put('demo-videos/quiet.mp4', 'video fixture');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $video = DemoVideo::create(['user_id' => $teacher->id, 'title' => 'Quiet demo', 'file_path' => 'demo-videos/quiet.mp4']);
        $reason = 'The audio is too quiet.';

        $qualityCheck = $this->mock(DemoVideoQualityCheck::class);
        $qualityCheck->shouldReceive('rejectionReason')->once()->andReturn($reason);
        (new ReviewDemoVideo($video->id))->handle($qualityCheck);

        $this->assertSame(DemoVideo::REJECTED, $video->refresh()->review_status);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Demo video review')
            ->assertSee($video->title)
            ->assertSee($reason);
        $adminPlayback = route('admin.demo-videos.play', $video);
        $this->get(route('admin.demo-videos.index'))->assertOk()
            ->assertSee($video->title)->assertSee($reason)->assertSee($adminPlayback);
        $this->get($adminPlayback, ['Range' => 'bytes=0-4'])->assertStatus(206);
        $this->actingAs($teacher)->get(route('teacher.demo-videos.index'))->assertOk()->assertSee($reason);
        $this->get(route('teacher.demo-videos.index', ['review_status' => DemoVideo::REJECTED]))
            ->assertOk()->assertSee($video->title);
        $this->get(route('teacher.demo-videos.index', ['review_status' => DemoVideo::APPROVED]))
            ->assertOk()->assertDontSee($video->title);
        $this->actingAs($student)->get(route('student.demo-videos.index'))->assertOk()->assertDontSee($video->title);
        $this->get($adminPlayback)->assertForbidden();
        $this->get(route('student.demo-videos.play', $video))->assertNotFound();
    }

    public function test_upload_rejects_unsupported_and_oversized_files(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);

        foreach ([
            UploadedFile::fake()->create('demo.pdf', 1, 'application/pdf'),
            UploadedFile::fake()->create('demo.mp4', 64 * 1024 + 1, 'video/mp4'),
        ] as $file) {
            $this->actingAs($teacher)->from(route('teacher.demo-videos.index'))
                ->post(route('teacher.demo-videos.store'), ['title' => 'Demo', 'video' => $file])
                ->assertRedirect(route('teacher.demo-videos.index'))->assertSessionHasErrors('video');
        }

        $this->assertDatabaseCount('demo_videos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_request_over_php_post_limit_shows_a_friendly_page(): void
    {
        $this->call('POST', route('teacher.demo-videos.store'), server: ['CONTENT_LENGTH' => (string) (1024 ** 3)])
            ->assertStatus(413)
            ->assertSee('Video upload too large')
            ->assertSee('Return to Demo videos');
    }
}
