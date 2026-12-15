<?php

namespace Tests\Feature;

use App\Jobs\EncodeDemoVideoStream;
use App\Jobs\ExpireDemoVideoUpload;
use App\Jobs\ReviewDemoVideo;
use App\Models\AcademicClass;
use App\Models\DemoVideo;
use App\Models\LiveClass;
use App\Models\Subject;
use App\Models\StudentCurriculumRequest;
use App\Models\User;
use App\Services\DemoVideoHlsEncoder;
use App\Services\DemoVideoQualityCheck;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoVideosTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_replaces_only_the_matching_subject_preview_when_a_demo_is_playable(): void
    {
        $this->seed(\Database\Seeders\AcademicClassSeeder::class);
        $disk = Storage::fake('local');
        $class = AcademicClass::where('grade_number', 8)->firstOrFail();
        $student = User::factory()->create(['role' => 'student', 'preferred_class_id' => $class->id]);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $math = Subject::where('slug', 'mathematics')->firstOrFail();
        $offering = $class->classSubjects()->where('subject_id', $math->id)->firstOrFail();
        $primary = AcademicClass::where('grade_number', 6)->firstOrFail()->classSubjects()
            ->where('subject_id', $math->id)->firstOrFail();
        $demo = DemoVideo::create(['user_id' => $teacher->id, 'class_subject_id' => $primary->id,
            'title' => 'Algebra lesson', 'file_path' => 'demo-videos/algebra.mp4']);
        $demo->additionalClassSubjects()->attach($offering);
        $disk->put($demo->file_path, 'video');
        $url = route('student.dashboard');
        $count = $class->classSubjects()->count();
        $before = $this->actingAs($student)->get($url)->assertOk()->assertDontSee('Algebra lesson');
        $this->assertSame($count, substr_count($before->getContent(), 'Coming soon'));
        $demo->forceFill(['review_status' => DemoVideo::APPROVED])->save();
        $after = $this->get($url)->assertOk()->assertSee('Algebra lesson')->assertSee('Class 8 · Mathematics')
            ->assertDontSee('<h3>Mathematics</h3>', false)->assertSee('<h3>English</h3>', false);
        $this->assertSame($count - 1, substr_count($after->getContent(), 'Coming soon'));
        $disk->delete($demo->file_path);
        $this->get($url)->assertOk()->assertSee('<h3>Mathematics</h3>', false)->assertDontSee('Algebra lesson');
    }

    public function test_matching_uploads_fulfil_requests_across_portals_until_the_last_demo_is_withdrawn(): void
    {
        $this->seed(\Database\Seeders\AcademicClassSeeder::class);
        Storage::fake('local');
        Queue::fake();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student', 'board' => 'UP Board',
            'preferred_class_id' => AcademicClass::where('grade_number', 8)->value('id')]);
        $base = ['student_id' => $student->id, 'subject' => 'Math', 'curriculum' => 'Class 8'];
        $target = StudentCurriculumRequest::create(['chapter' => 'Matrices'] + $base);
        $automatic = StudentCurriculumRequest::create(['chapter' => 'Linear equations'] + $base);
        $other = StudentCurriculumRequest::create(['chapter' => 'Linear equations', 'subject' => 'Science'] + $base);
        $wrongClass = StudentCurriculumRequest::create(['chapter' => 'Linear equations', 'curriculum' => 'Class 9'] + $base);
        $form = route('teacher.demo-videos.index', ['curriculum_request_id' => $target->id]);
        $this->actingAs($teacher)->get(route('teacher.student-curriculum-requests.index'))->assertSee($form);
        $this->get($form)->assertOk()->assertSee('value="Matrices"', false);
        $upload = fn () => [
            'title' => 'Algebra introduction', 'class_range' => '6-8',
            'subject_id' => Subject::where('slug', 'mathematics')->value('id'),
            'topic' => 'LINEAR   equations', 'monthly_teaching_fee' => '500',
            'video' => UploadedFile::fake()->createWithContent('math.mp4', "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom"),
        ];
        $store = route('teacher.demo-videos.store');
        $this->post($store, ['curriculum_request_id' => $other->id] + $upload())->assertSessionHasErrors('curriculum_request_id');
        $this->assertDatabaseCount('demo_videos', 0);
        $this->post($store, ['curriculum_request_id' => (string) $target->id] + $upload())->assertSessionHasNoErrors();
        $first = DemoVideo::sole();
        $this->assertSame('fulfilled', $target->refresh()->status);
        $this->assertSame('fulfilled', $automatic->refresh()->status);
        $this->assertSame('pending', $other->refresh()->status);
        $this->assertSame('pending', $wrongClass->refresh()->status);
        $this->get(route('teacher.student-curriculum-requests.index'))->assertOk()->assertSee('Fulfilled');
        $this->actingAs($student)->get(route('student.curriculum-requests.index'))->assertOk()->assertSee('Fulfilled');
        $this->actingAs($admin)->get(route('admin.student-curriculum-requests.index'))->assertOk()->assertSee('value="fulfilled" selected', false);
        $this->actingAs($teacher)->post($store, $upload())->assertSessionHasNoErrors();
        $this->actingAs($admin)->patch(route('admin.demo-videos.reject', $first), ['reason' => 'Audio'])->assertSessionHasNoErrors();
        $this->assertSame('pending', $target->refresh()->status);
        $this->assertSame('fulfilled', $automatic->refresh()->status);
        $this->delete(route('admin.demo-videos.destroy', DemoVideo::latest('id')->first()), ['confirm_delete' => 'DELETE'])->assertSessionHasNoErrors();
        $this->assertSame('pending', $automatic->refresh()->status);
    }

    public function test_missing_approved_demo_can_be_restored_without_replacing_its_subscription(): void
    {
        $disk = Storage::fake('local');
        Queue::fake();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $admin = User::factory()->create(['role' => 'admin']);
        $demo = DemoVideo::create([
            'user_id' => $teacher->id, 'title' => 'Demo to restore',
            'file_path' => 'demo-videos/missing.mp4', 'monthly_teaching_fee' => '650.00',
        ]);
        $demo->forceFill(['review_status' => DemoVideo::APPROVED, 'hls_directory' => 'old-stream'])->save();
        $subscription = $demo->subscriptions()->create(['student_id' => $student->id]);
        $this->actingAs($student)->get(route('student.demo-videos.index'))->assertOk()->assertDontSee($demo->title);
        $this->get(route('student.demo-videos.checkout', $demo))->assertNotFound();
        $this->post(route('student.demo-videos.test-order', $demo))->assertNotFound();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertViewHas('totalSubscriptions', 0);

        $route = route('teacher.demo-videos.replace', $demo);
        $this->actingAs(User::factory()->create(['role' => 'teacher']))->patch($route)->assertNotFound();
        $this->actingAs($teacher)->get(route('teacher.demo-videos.index'))->assertOk()->assertSee('Replacement MP4');
        $this->patch($route, ['replacement_video' => UploadedFile::fake()->createWithContent(
            'replacement.mp4', "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom",
        )])->assertRedirect(route('teacher.demo-videos.index'))->assertSessionHasNoErrors();

        $demo->refresh();
        $this->assertSame(DemoVideo::PENDING, $demo->review_status);
        Queue::assertPushed(ReviewDemoVideo::class);
        $this->assertNull($demo->hls_directory);
        $disk->assertExists($demo->file_path);
        $this->assertTrue($demo->subscriptions()->sole()->is($subscription));
        $this->patch($route)->assertConflict();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertViewHas('totalSubscriptions', 0);
        $this->patch(route('admin.demo-videos.approve', $demo))->assertSessionHasNoErrors();
        $expiredStudent = User::factory()->create(['role' => 'student']);
        $demo->subscriptions()->create(['student_id' => $expiredStudent->id])->forceFill(['expires_at' => now()->subDay()])->save();
        $this->get(route('admin.dashboard'))->assertOk()->assertViewHas('totalSubscriptions', 1);
        $this->actingAs($student)->get(route('student.demo-videos.play', $demo))->assertOk();
    }

    public function test_admin_can_filter_reviews_waiting_at_least_thirty_minutes(): void
    {
        $this->freezeTime();
        $disk = Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);
        foreach ([30 => 'Overdue demo', 29 => 'Recent demo'] as $minutes => $title) {
            $demo = DemoVideo::create(['user_id' => $teacher->id, 'title' => $title, 'file_path' => 'demo-videos/pending-'.$minutes.'.mp4']);
            $demo->forceFill(['review_status' => DemoVideo::MANUAL_REVIEW, 'updated_at' => now()->subMinutes($minutes)])->save();
            $disk->put($demo->file_path, 'video fixture');
        }

        $missing = DemoVideo::create(['user_id' => $teacher->id, 'title' => 'Missing demo', 'file_path' => 'demo-videos/missing.mp4']);
        $missing->forceFill(['updated_at' => now()->subHour()])->save();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.demo-videos.index', ['overdue' => 1]))->assertOk()
            ->assertSee('Overdue reviews (1)')->assertSee('Overdue demo')->assertDontSee('Recent demo')->assertDontSee('Missing demo');
        $this->get(route('admin.demo-videos.index'))->assertOk()
            ->assertSee('2 available videos')->assertSee('Recent demo')->assertDontSee('Missing demo');
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Missing demo');
        $disk->delete(DemoVideo::whereKeyNot($missing->id)->pluck('file_path')->all());
        $this->get(route('admin.demo-videos.index'))->assertOk()
            ->assertSee('No demo videos are available.')->assertSee('Overdue reviews (0)');
        $this->assertDatabaseCount('demo_videos', 3);
    }

    public function test_recent_demo_videos_hide_missing_files_without_displacing_available_videos(): void
    {
        $disk = Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $disk->put('demo-videos/available.mp4', 'video fixture');
        DemoVideo::create(['user_id' => $teacher->id, 'title' => 'Available demo', 'file_path' => 'demo-videos/available.mp4']);

        foreach (range(1, 3) as $index) {
            DemoVideo::create(['user_id' => $teacher->id, 'title' => 'Missing demo '.$index, 'file_path' => 'demo-videos/missing-'.$index.'.mp4']);
        }

        $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk()
            ->assertSee('Available demo')->assertDontSee('Missing demo');
        $this->assertDatabaseCount('demo_videos', 4);
    }

    public function test_teacher_and_student_dashboards_hide_subscription_activity_until_a_missing_demo_is_restored(): void
    {
        $disk = Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $class = AcademicClass::create(['name' => 'Class 5', 'grade_number' => 5, 'is_active' => true]);
        $student->forceFill(['preferred_class_id' => $class->id])->save();
        $subject = Subject::create(['name' => 'Math', 'slug' => 'math', 'is_active' => true]);
        $offering = $class->classSubjects()->create(['subject_id' => $subject->id]);
        $demo = DemoVideo::create([
            'user_id' => $teacher->id, 'class_subject_id' => $offering->id, 'title' => 'Subscriber demo',
            'file_path' => 'demo-videos/subscriber.mp4', 'monthly_teaching_fee' => '100.00',
        ]);
        $demo->forceFill(['review_status' => DemoVideo::APPROVED])->save();
        $demo->subscriptions()->create(['student_id' => $student->id])->forceFill(['expires_at' => now()->addDays(3)])->save();
        LiveClass::create([
            'teacher_id' => $teacher->id, 'class_subject_id' => $offering->id, 'demo_video_id' => $demo->id,
            'topic' => 'Subscriber session', 'starts_at' => now()->addHour(), 'ends_at' => now()->addHours(2),
            'meeting_url' => 'https://meet.example.test/class',
        ]);
        $group = [$teacher->id, $class->id];
        $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk()
            ->assertDontSee($student->email)->assertDontSee('Subscriber session')
            ->assertDontSee(route('teacher.class-chats.show', $group));
        $this->actingAs($student)->get(route('student.dashboard'))->assertOk()
            ->assertDontSee('Subscriber demo')->assertDontSee('Subscriber session')->assertDontSee('Subscription reminders')
            ->assertDontSee(route('student.class-chats.show', $group));

        $disk->put($demo->file_path, 'video fixture');
        $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk()
            ->assertSee($student->email)->assertSee('Subscriber session')->assertSee(route('teacher.class-chats.show', $group));
        $this->actingAs($student)->get(route('student.dashboard'))->assertOk()
            ->assertSee('Subscriber demo')->assertSee('Subscriber session')->assertSee('Subscription reminders')
            ->assertSee(route('student.class-chats.show', $group));
        $this->assertDatabaseCount('demo_video_subscriptions', 1);
    }

    public function test_earnings_only_estimate_active_subscriptions_for_available_approved_demos(): void
    {
        $disk = Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $expiredStudent = User::factory()->create(['role' => 'student']);
        $demo = DemoVideo::create([
            'user_id' => $teacher->id, 'title' => 'Subscriber demo', 'file_path' => 'demo-videos/earnings.mp4',
            'monthly_teaching_fee' => '100.00',
        ]);
        $demo->forceFill(['review_status' => DemoVideo::APPROVED])->save();
        $demo->subscribeStudent($student->id, 10000);
        $demo->subscribeStudent($expiredStudent->id, 10000)->forceFill(['expires_at' => now()->subDay()])->save();

        foreach ([$teacher, $admin] as $viewer) {
            $this->actingAs($viewer)->get(route($viewer->role.'.earnings.index'))->assertOk()
                ->assertViewHas('demoTotals', fn ($totals) => (int) $totals->teacher_net === 0 && (int) $totals->platform === 0);
        }

        $disk->put($demo->file_path, 'video fixture');
        foreach ([$teacher, $admin] as $viewer) {
            $this->actingAs($viewer)->get(route($viewer->role.'.earnings.index'))->assertOk()
                ->assertViewHas('demoTotals', fn ($totals) => (int) $totals->teacher_net === 7764 && (int) $totals->platform === 2000);
        }
        $this->assertDatabaseCount('demo_video_subscriptions', 2);
    }

    public function test_a_demo_accepts_one_class_range_with_a_custom_fee(): void
    {
        $this->seed(\Database\Seeders\AcademicClassSeeder::class);
        Storage::fake('local');
        Queue::fake();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $classIds = AcademicClass::whereBetween('grade_number', [9, 10])->orderBy('grade_number')->pluck('id')->all();
        $subjectId = Subject::where('slug', 'mathematics')->value('id');

        $this->actingAs($teacher)->get(route('teacher.demo-videos.index'))->assertOk()
            ->assertSee('<select id="video-classes" name="class_range" required', false)
            ->assertDontSee('name="class_ranges[]"', false)
            ->assertSeeInOrder(['Classes 1–5', 'Classes 6–8', 'Classes 9 & 10', 'Classes 11 & 12'])
            ->assertSee('₹1,000 for Classes 9–10')->assertSee('₹1,200 for Classes 11–12')->assertSee('Mathematics');

        $upload = [
            'title' => 'Fractions across grades',
            'class_range' => '9-10',
            'subject_id' => $subjectId,
            'topic' => 'Fractions',
            'monthly_teaching_fee' => '625.50',
            'syllabus' => UploadedFile::fake()->createWithContent('fractions-syllabus.pdf', "%PDF-1.4\n%%EOF\n"),
            'video' => UploadedFile::fake()->createWithContent('fractions.mp4', "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom"),
        ];
        $this->post(route('teacher.demo-videos.store'), array_replace($upload, ['class_range' => ['9-10', '11-12']]))
            ->assertSessionHasErrors('class_range');
        $this->post(route('teacher.demo-videos.store'), array_replace($upload, ['subject_id' => 0]))
            ->assertSessionHasErrors('subject_id');
        $this->post(route('teacher.demo-videos.store'), $upload)->assertRedirect(route('teacher.demo-videos.index'));

        $video = DemoVideo::sole();
        $this->assertSame('625.50', $video->monthly_teaching_fee);
        Storage::disk('local')->assertExists($video->syllabus_path);
        $this->assertEquals($classIds[0], $video->classSubject->class_id);
        $this->assertEquals(array_slice($classIds, 1), $video->additionalClassSubjects()->orderBy('class_id')->pluck('class_id')->all());
        $video->forceFill(['review_status' => DemoVideo::APPROVED])->save();

        foreach ($classIds as $classId) {
            $this->actingAs(User::factory()->create(['role' => 'student', 'preferred_class_id' => $classId]));
            $this->get(route('student.demo-videos.index', ['class_id' => $classId]))->assertOk()
                ->assertSee('Fractions across grades');
        }
    }

    public function test_teacher_can_add_a_subject_to_the_demo_upload_dropdown(): void
    {
        $this->seed(\Database\Seeders\AcademicClassSeeder::class);
        Storage::fake('local');
        Queue::fake();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $classIds = AcademicClass::whereBetween('grade_number', [9, 10])->orderBy('id')->pluck('id');
        $form = route('teacher.demo-videos.index');
        $upload = route('teacher.demo-videos.store');
        $fields = [
            'title' => 'Robotics demo', 'class_range' => '9-10', 'subject_id' => 'other',
            'topic' => 'Sensors', 'monthly_teaching_fee' => '625.50',
        ];
        $videoFile = fn () => UploadedFile::fake()->createWithContent('robotics.mp4', "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom");

        $this->actingAs($teacher)->get($form)->assertOk()->assertSee('value="other"', false)->assertSee('New subject name');
        $this->post($upload, $fields + ['video' => $videoFile()])->assertSessionHasErrors('new_subject_name');
        $this->post($upload, $fields + ['video' => $videoFile(), 'new_subject_name' => '  Robotics   & Coding  '])
            ->assertRedirect($form)->assertSessionHasNoErrors();

        $subject = Subject::where('name', 'Robotics & Coding')->sole();
        $this->assertEquals($classIds->all(), $subject->classSubjects()->orderBy('class_id')->pluck('class_id')->all());
        $this->assertSame($subject->id, DemoVideo::sole()->classSubject->subject_id);
        $this->get($form)->assertOk()->assertSee('Robotics & Coding');
        $this->post($upload, $fields + ['video' => $videoFile(), 'new_subject_name' => 'robotics & coding'])
            ->assertRedirect($form)->assertSessionHasNoErrors();
        $this->assertSame(1, Subject::whereRaw('LOWER(name) = ?', ['robotics & coding'])->count());
        $this->assertSame(2, $subject->classSubjects()->count());

        $this->post($upload, array_replace($fields, ['subject_id' => $subject->id]) + ['video' => $videoFile()])
            ->assertRedirect($form)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('demo_videos', 3);
    }

    public function test_teacher_uploads_a_demo_video_and_student_can_play_it(): void
    {
        $this->freezeTime();
        Storage::fake('local');
        config(['queue.default' => 'database']);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $class = AcademicClass::create(['name' => 'Class 5', 'grade_number' => 5, 'is_active' => true]);
        $student->forceFill(['preferred_class_id' => $class->id])->save();
        $otherClass = AcademicClass::create(['name' => 'Class 6', 'grade_number' => 6, 'is_active' => true]);
        $subject = Subject::create(['name' => 'Mathematics', 'slug' => 'mathematics', 'is_active' => true]);
        $classSubject = $class->classSubjects()->create(['subject_id' => $subject->id]);

        $upload = [
            'title' => 'Introduction to fractions',
            'class_id' => $class->id,
            'class_subject_id' => $classSubject->id,
            'topic' => 'Equivalent fractions',
            'monthly_teaching_fee' => '499.99',
            'video' => UploadedFile::fake()->createWithContent('fractions.mp4', "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom"),
        ];
        $upload['video']->sizeToReport = 1_000_000_000;
        $this->actingAs($teacher)->from(route('teacher.demo-videos.index'))
            ->post(route('teacher.demo-videos.store'), array_replace($upload, ['class_id' => $otherClass->id]))
            ->assertSessionHasErrors('class_subject_id');
        $this->assertDatabaseCount('demo_videos', 0);
        $this->post(route('teacher.demo-videos.store'), ['title' => 'Incomplete'], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('video');
        $this->get(route('teacher.demo-videos.index'))->assertOk();
        $this->get(route('teacher.dashboard'))->assertOk()
            ->assertSee('Upload a note')
            ->assertSee(route('teacher.demo-videos.store', ['return_to' => 'dashboard']));
        $this->post(route('teacher.demo-videos.store', ['return_to' => 'dashboard']), $upload, ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('redirect', route('teacher.dashboard'))->assertSessionHas('success');

        $video = DemoVideo::sole();
        $this->assertEquals($classSubject->id, $video->class_subject_id);
        $this->assertSame('Equivalent fractions', $video->topic);
        $this->assertSame('499.99', $video->monthly_teaching_fee);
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
        $checkout = route('student.demo-videos.checkout', $video);
        $testOrder = route('student.demo-videos.test-order', $video);
        $this->get($checkout)->assertRedirect(route('student.login'));

        $this->assertDatabaseHas('jobs', [
            'queue' => 'demo-video-reviews',
            'available_at' => $video->created_at->timestamp,
        ]);
        $this->assertDatabaseHas('jobs', ['queue' => 'demo-video-streams']);
        $this->assertNotNull(Queue::connection('database')->pop('demo-video-reviews'));
        $this->actingAs($student)->get(route('student.demo-videos.index'))->assertOk()->assertDontSee($video->title);
        $this->get(route('student.dashboard'))->assertOk()->assertDontSee($video->title);
        $this->get(route('student.demo-videos.play', $video))->assertNotFound();
        $this->post(route('student.demo-videos.subscribe', $video))->assertNotFound();
        $this->get($checkout)->assertNotFound();
        $this->postJson($testOrder)->assertNotFound();

        $qualityCheck = $this->mock(DemoVideoQualityCheck::class);
        $qualityCheck->shouldReceive('rejectionReason')->once()->andReturnNull();
        (new ReviewDemoVideo($video->id))->handle($qualityCheck);
        $this->assertSame(DemoVideo::APPROVED, $video->refresh()->review_status);

        $this->actingAs($student)->get(route('student.demo-videos.index'))->assertOk()->assertSee($video->title);
        $this->get(route('student.dashboard'))->assertOk()
            ->assertSee($video->title)
            ->assertSee(route('student.demo-videos.play', $video))
            ->assertSee('Monthly subscription')->assertSee('Subscribe')->assertSee($checkout);
        config(['services.razorpay.demo_test_key' => null, 'services.razorpay.demo_test_secret' => null]);
        $this->get($checkout)->assertOk()->assertDontSee('Razorpay Test Mode')
            ->assertSee($video->title)->assertSee($teacher->name)->assertSee($class->name)->assertSee($subject->name)
            ->assertSee($video->topic)->assertSee('₹549.99')->assertDontSee('Platform fee')->assertDontSee('₹499.99')
            ->assertDontSee('Subscribe for free')
            ->assertSee('Razorpay Checkout')->assertSee('Razorpay Checkout is currently unavailable')
            ->assertSee('aria-describedby="razorpay-unavailable" disabled>Pay with Razorpay', false)
            ->assertSee(route('student.demo-videos.play', $video))
            ->assertDontSee('checkout.razorpay.com');
        $subscriptions = route('student.demo-videos.index', ['filter' => 'subscribed']);
        $subscribe = route('student.demo-videos.subscribe', [$video, 'return_to' => 'checkout']);
        $this->post($subscribe, ['listed_price_paise' => '49999'])->assertRedirect($checkout);
        $this->post(route('student.demo-videos.subscribe', $video))->assertRedirect($checkout);
        $this->assertDatabaseCount('demo_video_subscriptions', 0);
        $video->subscribeStudent($student->id, 49999);
        $this->assertDatabaseHas('demo_video_subscriptions', [
            'demo_video_id' => $video->id, 'student_id' => $student->id, 'listed_price_paise' => 49999,
            'charged_paise' => 0, 'platform_share_paise' => 10000, 'teacher_net_paise' => 38819,
        ]);
        $this->assertDatabaseCount('payments', 0);
        $this->get($checkout)->assertOk()->assertSee('Your subscription is active')->assertSee('Chat')
            ->assertSee('View live classes')->assertSee($subscriptions)->assertDontSee('Subscribe for free')
            ->assertDontSee('Razorpay Checkout');
        $this->get(route('student.demo-videos.index'))->assertOk()
            ->assertSee('Subscription active')->assertDontSee($checkout)->assertDontSee('Test payment');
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
        $this->actingAs($otherTeacher)->get(route('teacher.earnings.index'))->assertOk()->assertDontSee('₹388.19');
        $this->get(route('teacher.dashboard'))->assertOk()->assertDontSee($student->name)->assertDontSee($student->email);
        $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk()->assertSee($student->name)->assertSee($student->email);
        $this->get(route('teacher.earnings.index'))->assertOk()
            ->assertSee('Demo subscription estimates')->assertSee('₹388.19')->assertDontSee('Estimated platform share');
        $this->get(route('teacher.demo-videos.index'))->assertOk()->assertSee('Teacher platform fee (10%)')
            ->assertDontSee('Student pays')->assertDontSee('₹549.99');
    }

    public function test_hosted_razorpay_checkout_requires_test_keys_and_verifies_the_sandbox_payment(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $outsider = User::factory()->create(['role' => 'student']);
        $video = DemoVideo::create([
            'user_id' => $teacher->id, 'title' => 'Test demo', 'file_path' => 'demo-videos/test.mp4', 'monthly_teaching_fee' => '499.95',
        ]);
        $video->forceFill(['review_status' => DemoVideo::APPROVED])->save();

        Storage::fake('local')->put($video->file_path, 'video fixture');
        $checkout = route('student.demo-videos.checkout', $video);
        $orderUrl = route('student.demo-videos.test-order', $video);
        $verifyUrl = route('student.demo-videos.test-verify', $video);
        $secret = 'sample-secret-for-framework-tests';
        $payment = ['id' => 'pay_Demo1', 'order_id' => 'order_Demo1', 'amount' => 54995, 'currency' => 'INR'];
        Http::preventStrayRequests();
        Http::fake([
            'api.razorpay.com/v1/orders' => Http::response(['id' => 'order_Demo1', 'amount' => 54995, 'currency' => 'INR']),
            'api.razorpay.com/v1/payments/pay_Demo1' => Http::sequence()
                ->push(array_replace($payment, ['amount' => 200, 'status' => 'authorized']))
                ->push($payment + ['status' => 'authorized']),
            'api.razorpay.com/v1/payments/pay_Demo1/capture' => Http::response($payment + ['status' => 'captured']),
        ]);
        config(['services.razorpay.demo_test_key' => 'rzp_live_Example', 'services.razorpay.demo_test_secret' => $secret]);
        $this->actingAs($student)->postJson($orderUrl)->assertServiceUnavailable();
        Http::assertNothingSent();

        config(['services.razorpay.demo_test_key' => 'rzp_test_Example']);
        $video->update(['monthly_teaching_fee' => '0.50']);
        $this->get($checkout)->assertOk()->assertSee('needs a listed price of at least ₹1.00')->assertDontSee('Subscribe for free');
        $this->postJson($orderUrl)->assertUnprocessable();
        Http::assertNothingSent();

        $video->update(['monthly_teaching_fee' => '499.95']);
        $this->get($checkout)
            ->assertOk()->assertSee('checkout.razorpay.com/v1/checkout.js')
            ->assertDontSee('success@razorpay')->assertSee('₹549.95')->assertDontSee('₹0.00')
            ->assertSee('Pay ₹549.95 with Razorpay')->assertSee('No money will be charged')->assertDontSee('Subscribe for free')
            ->assertDontSee('razorpay-unavailable')
            ->assertDontSee('<script src="https://checkout.razorpay.com', false);
        Http::assertNothingSent();
        $this->postJson($orderUrl, ['amount' => 100])->assertCreated()->assertJsonPath('key', 'rzp_test_Example')
            ->assertJsonPath('order_id', 'order_Demo1')->assertJsonPath('amount', 54995);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.razorpay.com/v1/orders' && $request['amount'] === 54995);
        $video->update(['monthly_teaching_fee' => '550.00']);
        $proof = [
            'razorpay_order_id' => 'order_Demo1',
            'razorpay_payment_id' => 'pay_Demo1',
            'razorpay_signature' => hash_hmac('sha256', 'order_Demo1|pay_Demo1', $secret),
        ];
        $this->actingAs($outsider)->postJson($verifyUrl, $proof)->assertNotFound();
        $this->actingAs($student)->postJson($verifyUrl, array_replace($proof, ['razorpay_signature' => str_repeat('0', 64)]))
            ->assertUnprocessable();
        $this->postJson($verifyUrl, $proof)->assertUnprocessable();
        $this->assertDatabaseCount('demo_video_subscriptions', 0);

        $this->postJson($verifyUrl, $proof)->assertOk()->assertJsonPath('redirect', $checkout);
        $this->postJson($verifyUrl, $proof)->assertOk();
        $this->get($checkout)->assertOk()->assertSee('Your subscription is active')
            ->assertSee('₹549.95')->assertDontSee('₹0.00')
            ->assertDontSee('Razorpay Checkout')->assertDontSee('checkout.razorpay.com');
        $this->postJson($orderUrl)->assertConflict();
        $this->assertDatabaseHas('demo_test_checkout_orders', [
            'razorpay_order_id' => 'order_Demo1', 'razorpay_payment_id' => 'pay_Demo1', 'amount_paise' => 54995, 'teacher_fee_paise' => 49995,
        ]);
        $this->assertDatabaseHas('demo_video_subscriptions', [
            'demo_video_id' => $video->id, 'student_id' => $student->id,
            'listed_price_paise' => 54995, 'charged_paise' => 0, 'platform_share_paise' => 10000, 'teacher_net_paise' => 43697,
        ]);
        $this->assertDatabaseCount('demo_video_subscriptions', 1);
        $this->assertDatabaseCount('payments', 0);
        Http::assertSentCount(4);
    }

    public function test_students_see_the_renewal_reminder_one_week_before_expiry_and_verified_payment_extends_the_term(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 23)->startOfDay());
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $video = DemoVideo::create([
            'user_id' => $teacher->id, 'title' => 'Monthly maths', 'file_path' => 'demo-videos/monthly.mp4',
            'monthly_teaching_fee' => '200.00',
        ]);
        $video->forceFill(['review_status' => DemoVideo::APPROVED])->save();
        Storage::fake('local')->put($video->file_path, 'video fixture');
        $expiry = now()->addDays(8)->toImmutable();
        $video->subscribeStudent($student->id, 20000)->forceFill(['expires_at' => $expiry])->save();
        $checkout = route('student.demo-videos.checkout', $video);
        $order = route('student.demo-videos.test-order', $video);
        $verify = route('student.demo-videos.test-verify', $video);

        $this->actingAs($student)->get(route('student.dashboard'))->assertOk()->assertDontSee('Subscription reminders');
        $subscriptions = route('student.demo-videos.index', ['filter' => 'subscribed']);
        $this->get($subscriptions)->assertOk()->assertDontSee('Renew and pay');
        $this->postJson($order)->assertConflict();
        $this->travel(1)->day();
        $this->get(route('student.dashboard'))->assertOk()->assertSee('Subscription reminders')
            ->assertSee('Renew and pay')->assertSee('₹220.00')->assertSee($checkout);
        $this->get($subscriptions)->assertOk()->assertSee('Renew and pay')->assertSee($checkout.'#razorpay-checkout-heading');
        $this->get($checkout)->assertOk()->assertSee('Renew subscription')->assertSee('28 Feb 2027');

        $secret = 'renewal-test-secret';
        config(['services.razorpay.demo_test_key' => 'rzp_test_Example', 'services.razorpay.demo_test_secret' => $secret]);
        Http::fake([
            'api.razorpay.com/v1/orders' => Http::response(['id' => 'order_Renew1', 'amount' => 22000, 'currency' => 'INR']),
            'api.razorpay.com/v1/payments/pay_Renew1' => Http::response([
                'id' => 'pay_Renew1', 'order_id' => 'order_Renew1', 'amount' => 22000, 'currency' => 'INR', 'status' => 'captured',
            ]),
        ]);
        $this->postJson($order)->assertCreated();
        $proof = [
            'razorpay_order_id' => 'order_Renew1', 'razorpay_payment_id' => 'pay_Renew1',
            'razorpay_signature' => hash_hmac('sha256', 'order_Renew1|pay_Renew1', $secret),
        ];
        $this->postJson($verify, $proof)->assertOk();
        $this->postJson($verify, $proof)->assertOk();
        $newExpiry = $expiry->addMonthNoOverflow();
        $this->assertTrue($newExpiry->eq($video->subscriptions()->sole()->expires_at));
        $this->get($subscriptions)->assertOk()->assertDontSee('Renew and pay');
        $this->get(route('student.dashboard'))->assertOk()->assertDontSee('Subscription reminders');

        $this->travelTo($newExpiry);
        $this->get($checkout)->assertOk()->assertSee('Reactivate subscription')->assertDontSee('Your subscription is active');
        $this->assertFalse($video->subscriptions()->active()->exists());
    }

    public function test_student_catalog_filters_approved_demos_by_class_search_and_subscription(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher', 'name' => 'Riya Sharma']);
        $student = User::factory()->create(['role' => 'student']);
        $classFive = AcademicClass::create(['name' => 'Class 5', 'grade_number' => 5, 'is_active' => true]);
        $classSix = AcademicClass::create(['name' => 'Class 6', 'grade_number' => 6, 'is_active' => true]);
        $subject = Subject::create(['name' => 'Mathematics', 'slug' => 'math', 'is_active' => true]);
        $student->forceFill(['preferred_class_id' => $classFive->id])->save();
        $fiveMath = $classFive->classSubjects()->create(['subject_id' => $subject->id]);
        $sixMath = $classSix->classSubjects()->create(['subject_id' => $subject->id]);
        $fractions = DemoVideo::create([
            'user_id' => $teacher->id, 'class_subject_id' => $fiveMath->id, 'title' => 'Fractions practice',
            'topic' => 'Equivalent fractions', 'file_path' => 'demo-videos/five.mp4', 'monthly_teaching_fee' => 500,
        ]);
        $fractions->forceFill(['review_status' => DemoVideo::APPROVED])->save();
        $fractions->subscriptions()->create(['student_id' => $student->id]);
        $geometry = DemoVideo::create([
            'user_id' => $teacher->id, 'class_subject_id' => $sixMath->id, 'title' => 'Geometry workshop',
            'file_path' => 'demo-videos/six.mp4',
        ]);
        $geometry->forceFill(['review_status' => DemoVideo::APPROVED])->save();
        $disk = Storage::fake('local');
        $disk->put($fractions->file_path, 'video fixture');
        $disk->put($geometry->file_path, 'video fixture');
        DemoVideo::create([
            'user_id' => $teacher->id, 'class_subject_id' => $sixMath->id, 'title' => 'Pending lesson',
            'file_path' => 'demo-videos/pending.mp4',
        ]);

        $this->actingAs($student)->get(route('student.demo-videos.index'))->assertOk()
            ->assertDontSee('All classes')->assertSee('Search demos')
            ->assertSee('₹550.00/month')->assertDontSee('Includes the platform fee')->assertSee($fractions->title)->assertDontSee($geometry->title)
            ->assertDontSee('Pending lesson');
        $this->get(route('student.demo-videos.index', ['class_id' => $classSix->id, 'q' => 'riya']))
            ->assertOk()->assertDontSee($geometry->title)->assertDontSee($fractions->title);
        $this->get(route('student.dashboard', ['class_id' => $classSix->id]))
            ->assertOk()->assertSee($fractions->title)->assertDontSee($geometry->title);
        foreach (['play', 'checkout'] as $action) {
            $this->get(route('student.demo-videos.'.$action, $geometry))->assertNotFound();
        }
        foreach (['subscribe', 'test-order', 'test-verify'] as $action) {
            $this->postJson(route('student.demo-videos.'.$action, $geometry))->assertNotFound();
        }
        $this->get(route('student.demo-videos.index', ['class_id' => $classFive->id, 'q' => 'EQUIVALENT']))
            ->assertOk()->assertSee($fractions->title)->assertDontSee($geometry->title);
        $this->get(route('student.demo-videos.index', ['filter' => 'subscribed', 'q' => 'mathematics']))
            ->assertOk()->assertSee($fractions->title)->assertSee('Subscription active')
            ->assertDontSee($geometry->title)->assertDontSee(route('student.demo-videos.checkout', $fractions));
        $this->get(route('student.demo-videos.index', ['q' => '%']))
            ->assertOk()->assertSee('No demos match your filters.');

        $sixthGrader = User::factory()->create(['role' => 'student', 'preferred_class_id' => $classSix->id]);
        $this->actingAs($sixthGrader)->get(route('student.demo-videos.index'))
            ->assertOk()->assertSee('Demo preview')->assertSee($geometry->title)->assertDontSee($fractions->title);
        $this->get(route('student.demo-videos.play', $fractions))->assertNotFound();
        $this->get(route('student.demo-videos.checkout', $fractions))->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->get(route('student.demo-videos.index'))->assertOk()
            ->assertDontSee($fractions->title)->assertDontSee($geometry->title);
    }

    public function test_rejected_video_stays_hidden_and_teacher_sees_the_reason(): void
    {
        Storage::fake('local')->put('demo-videos/quiet.mp4', 'video fixture');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $video = DemoVideo::create(['user_id' => $teacher->id, 'title' => 'Quiet demo', 'file_path' => 'demo-videos/quiet.mp4', 'monthly_teaching_fee' => 400]);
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
        $manualApproval = route('admin.demo-videos.approve', $video);
        $this->get(route('admin.demo-videos.index'))->assertOk()
            ->assertDontSee($video->title)->assertDontSee($adminPlayback)->assertDontSee($manualApproval);
        $this->get($adminPlayback, ['Range' => 'bytes=0-4'])->assertStatus(206);
        $this->actingAs($teacher)->get(route('teacher.demo-videos.index'))->assertOk()->assertSee($reason);
        $this->patch($manualApproval)->assertForbidden();
        $this->get(route('teacher.demo-videos.index', ['review_status' => DemoVideo::REJECTED]))
            ->assertOk()->assertSee('Demo video review notices')->assertSee($reason)
            ->assertDontSee(route('teacher.demo-videos.play', $video));
        $this->get(route('teacher.demo-videos.index', ['review_status' => DemoVideo::APPROVED]))
            ->assertOk()->assertDontSee(route('teacher.demo-videos.play', $video));
        $this->actingAs($student)->get(route('student.demo-videos.index'))->assertOk()->assertDontSee($video->title);
        $this->get($adminPlayback)->assertForbidden();
        $this->get(route('student.demo-videos.play', $video))->assertNotFound();
        $this->patch($manualApproval)->assertForbidden();

        $this->actingAs($admin)->from(route('admin.demo-videos.index'))->patch($manualApproval)
            ->assertRedirect(route('admin.demo-videos.index'))->assertSessionHas('success')->assertSessionHasNoErrors();
        $this->assertSame(DemoVideo::APPROVED, $video->refresh()->review_status);
        $this->assertNull($video->review_message);
        $this->get(route('admin.demo-videos.index'))->assertOk()->assertDontSee($manualApproval);

        $this->actingAs($student)->get(route('student.demo-videos.index'))->assertOk()->assertSee($video->title);
        $this->get(route('student.demo-videos.play', $video), ['Range' => 'bytes=0-4'])->assertStatus(206);
    }

    public function test_ai_review_cannot_overwrite_manual_approval_made_while_it_is_running(): void
    {
        Storage::fake('local')->put('demo-videos/pending.mp4', 'video fixture');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $admin = User::factory()->create(['role' => 'admin']);
        $video = DemoVideo::create([
            'user_id' => $teacher->id,
            'title' => 'Pending demo',
            'monthly_teaching_fee' => 400,
            'file_path' => 'demo-videos/pending.mp4',
        ]);

        $qualityCheck = $this->mock(DemoVideoQualityCheck::class);
        $qualityCheck->shouldReceive('rejectionReason')->once()->andReturnUsing(function () use ($admin, $video) {
            $this->actingAs($admin)->patch(route('admin.demo-videos.approve', $video))->assertRedirect();

            return 'The audio is too quiet.';
        });
        (new ReviewDemoVideo($video->id))->handle($qualityCheck);
        (new ReviewDemoVideo($video->id))->handle($qualityCheck);

        $this->assertSame(DemoVideo::APPROVED, $video->refresh()->review_status);
        $this->assertNull($video->review_message);
    }

    public function test_admin_rejection_requires_a_reason_that_the_teacher_can_see(): void
    {
        Storage::fake('local');
        Queue::fake();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $admin = User::factory()->create(['role' => 'admin']);
        $class = AcademicClass::create(['name' => 'Class 5', 'grade_number' => 5, 'is_active' => true]);
        $subject = Subject::create(['name' => 'Mathematics', 'slug' => 'mathematics', 'is_active' => true]);
        $classSubject = $class->classSubjects()->create(['subject_id' => $subject->id]);
        $video = DemoVideo::create([
            'user_id' => $teacher->id,
            'title' => 'Geometry recording',
            'file_path' => 'demo-videos/geometry.mp4',
            'class_subject_id' => $classSubject->id,
            'topic' => 'Triangles',
            'monthly_teaching_fee' => '400.00',
        ]);
        Storage::disk('local')->put($video->file_path, 'video fixture');
        $reason = 'The narration is hard to hear. Please record again with a closer microphone.';
        $reject = route('admin.demo-videos.reject', $video);
        $adminVideos = route('admin.demo-videos.index');

        $this->actingAs($teacher)->patch($reject, ['reason' => $reason])->assertForbidden();
        $this->actingAs($admin)->get($adminVideos)->assertOk()->assertSee($reject)->assertSee('Rejection reason');
        $this->from($adminVideos)->patch($reject, ['reason' => '   '])
            ->assertRedirect($adminVideos)->assertSessionHasErrors('reason');
        $this->assertSame(DemoVideo::PENDING, $video->refresh()->review_status);
        $this->patch($reject, ['reason' => $reason])->assertRedirect($adminVideos)->assertSessionHas('success');
        $this->assertSame(DemoVideo::REJECTED, $video->refresh()->review_status);
        $this->assertSame($reason, $video->review_message);
        $this->get($adminVideos)->assertOk()->assertDontSee($video->title);

        $qualityCheck = $this->mock(DemoVideoQualityCheck::class);
        $qualityCheck->shouldNotReceive('rejectionReason');
        (new ReviewDemoVideo($video->id))->handle($qualityCheck);

        $retryUrl = route('teacher.demo-videos.index', ['retry' => $video->id]);
        $this->actingAs($teacher)->get(route('teacher.dashboard'))
            ->assertOk()->assertSee($reason)->assertSee($retryUrl)
            ->assertDontSee(route('teacher.demo-videos.play', $video));
        $this->get($retryUrl)->assertOk()
            ->assertSee('Upload an improved recording')->assertSee($reason)
            ->assertSee('value="Geometry recording"', false)->assertSee('value="Triangles"', false)->assertSee('value="400.00"', false)
            ->assertDontSee(route('teacher.demo-videos.play', $video));
        $this->post(route('teacher.demo-videos.store'), [
            'title' => $video->title,
            'class_id' => $class->id,
            'class_subject_id' => $classSubject->id,
            'topic' => $video->topic,
            'monthly_teaching_fee' => '400.00',
            'video' => UploadedFile::fake()->createWithContent('improved.mp4', "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom"),
        ])->assertRedirect(route('teacher.demo-videos.index'))->assertSessionHasNoErrors();
        $replacement = DemoVideo::where('id', '!=', $video->id)->sole();
        $this->assertSame(DemoVideo::PENDING, $replacement->review_status);
        $this->assertSame(DemoVideo::REJECTED, $video->refresh()->review_status);
        Queue::assertPushed(ReviewDemoVideo::class, fn ($job) => $job->videoId === $replacement->id);

        $this->actingAs($otherTeacher)->get($retryUrl)->assertOk()->assertDontSee($video->title)->assertDontSee($reason);
        $this->actingAs($student)->get(route('student.demo-videos.index'))
            ->assertOk()->assertDontSee($video->title)->assertDontSee($reason);
    }

    public function test_all_fees_get_ai_review_and_admin_can_approve_while_pending(): void
    {
        Storage::fake('local');
        Queue::fake();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $class = AcademicClass::create(['name' => 'Class 5', 'grade_number' => 5, 'is_active' => true]);
        $student->forceFill(['preferred_class_id' => $class->id])->save();
        $subject = Subject::create(['name' => 'Mathematics', 'slug' => 'math', 'is_active' => true]);
        $classSubject = $class->classSubjects()->create(['subject_id' => $subject->id]);
        $upload = [
            'class_id' => $class->id,
            'class_subject_id' => $classSubject->id,
            'topic' => 'Geometry',
        ];

        $this->actingAs($teacher)->post(route('teacher.demo-videos.store'), $upload)
            ->assertSessionHasErrors('monthly_teaching_fee');

        foreach (['500.00', '1200.00'] as $fee) {
            $this->post(route('teacher.demo-videos.store'), $upload + [
                'title' => 'Geometry at '.$fee,
                'monthly_teaching_fee' => $fee,
                'video' => UploadedFile::fake()->createWithContent('geometry.mp4', "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom"),
            ])->assertRedirect(route('teacher.demo-videos.index'))->assertSessionHasNoErrors();
        }

        Queue::assertPushed(ReviewDemoVideo::class, 2);
        Queue::assertPushed(EncodeDemoVideoStream::class, 2);
        $boundary = DemoVideo::where('title', 'Geometry at 500.00')->sole();
        $premium = DemoVideo::where('title', 'Geometry at 1200.00')->sole();
        $this->assertSame(DemoVideo::PENDING, $boundary->review_status);
        $this->assertSame(DemoVideo::PENDING, $premium->review_status);

        $qualityCheck = $this->mock(DemoVideoQualityCheck::class);
        $qualityCheck->shouldReceive('rejectionReason')->once()
            ->andThrow(new \App\Services\ManualDemoReview('AI flagged speech quality.'));
        (new ReviewDemoVideo($boundary->id))->handle($qualityCheck);
        $this->assertSame(DemoVideo::MANUAL_REVIEW, $boundary->refresh()->review_status);

        $this->actingAs($student)->get(route('student.demo-videos.index'))->assertOk()->assertDontSee($premium->title);
        $adminVideos = route('admin.demo-videos.index');
        $this->actingAs($admin)->get($adminVideos)->assertOk()
            ->assertSee('₹500.00 per student per month')->assertSee('₹1,200.00 per student per month')
            ->assertSee('Needs admin approval');
        $this->from($adminVideos)->patch(route('admin.demo-videos.approve', $premium))
            ->assertRedirect($adminVideos)->assertSessionHasNoErrors();
        $this->assertSame(DemoVideo::APPROVED, $premium->refresh()->review_status);

        $this->actingAs($student)->get(route('student.demo-videos.index'))->assertOk()
            ->assertSee($premium->title)->assertSee('₹1,320.00/month')->assertSee('Subscribe')
            ->assertSee(route('student.demo-videos.checkout', $premium));
    }

    public function test_hls_playlists_and_segments_use_the_demo_playback_permissions(): void
    {
        $disk = Storage::fake('local');
        $disk->put('demo-videos/fractions.mp4', 'source video');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $video = DemoVideo::create([
            'user_id' => $teacher->id,
            'title' => 'Fractions stream',
            'file_path' => 'demo-videos/fractions.mp4',
        ]);
        $encoder = $this->mock(DemoVideoHlsEncoder::class);
        $encoder->shouldReceive('encode')->once()->andReturnUsing(function (string $source, string $output) {
            $this->assertFileExists($source);
            mkdir($output.'/v0');
            file_put_contents($output.'/master.m3u8', "#EXTM3U\nv0/index.m3u8");
            file_put_contents($output.'/v0/index.m3u8', "#EXTM3U\nsegment_00000.ts");
            file_put_contents($output.'/v0/segment_00000.ts', 'segment fixture');
        });
        (new EncodeDemoVideoStream($video->id))->handle($encoder);
        $this->assertNotNull($video->refresh()->hls_directory);
        (new EncodeDemoVideoStream($video->id))->handle($encoder);

        $master = 'master.m3u8';
        $segment = 'v0/segment_00000.ts';
        $this->actingAs($teacher)->get(route('teacher.demo-videos.index'))->assertOk()
            ->assertSee(route('teacher.demo-videos.stream', [$video, $master]))
            ->assertSee('demo-video-player.js');
        $this->get(route('teacher.demo-videos.stream', [$video, $master]))
            ->assertOk()->assertHeader('Content-Type', 'application/vnd.apple.mpegurl');
        $this->actingAs($otherTeacher)->get(route('teacher.demo-videos.stream', [$video, $segment]))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.demo-videos.stream', [$video, $segment]))->assertOk();

        $this->actingAs($student)->get(route('student.demo-videos.stream', [$video, $master]))->assertNotFound();
        $this->get(route('student.demo-videos.stream', [$video, $segment]))->assertNotFound();
        $video->forceFill(['review_status' => DemoVideo::APPROVED])->save();
        $this->get(route('student.demo-videos.stream', [$video, 'v0/index.m3u8']))->assertOk();
        $this->get(route('student.demo-videos.stream', [$video, $segment]))
            ->assertOk()->assertHeader('Content-Type', 'video/mp2t')->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('student.demo-videos.stream', [$video, 'v0/other.mp4']))->assertNotFound();
    }

    public function test_upload_rejects_unsupported_and_oversized_files(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);

        $oversizedVideo = UploadedFile::fake()->create('demo.mp4', 1, 'video/mp4');
        $oversizedVideo->sizeToReport = 1_000_000_001;
        foreach ([UploadedFile::fake()->create('demo.pdf', 1, 'application/pdf'), $oversizedVideo] as $file) {
            $this->actingAs($teacher)->from(route('teacher.demo-videos.index'))
                ->post(route('teacher.demo-videos.store'), ['title' => 'Demo', 'video' => $file])
                ->assertRedirect(route('teacher.demo-videos.index'))->assertSessionHasErrors('video');
        }

        $this->assertDatabaseCount('demo_videos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_request_over_php_post_limit_shows_a_friendly_page(): void
    {
        $this->call('POST', route('teacher.demo-videos.store'), server: ['CONTENT_LENGTH' => (string) (2 * 1024 ** 3)])
            ->assertStatus(413)
            ->assertSee('Video upload too large')
            ->assertSee('Return to Demo videos');
    }

    public function test_parallel_chunks_can_arrive_out_of_order_and_retry_without_creating_duplicate_videos(): void
    {
        $disk = Storage::fake('local');
        Queue::fake();
        config(['demo-videos.upload_chunk_bytes' => 8]);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $class = AcademicClass::create(['name' => 'Class 5', 'grade_number' => 5, 'is_active' => true]);
        $subject = Subject::create(['name' => 'Math', 'slug' => 'math', 'is_active' => true]);
        $offering = $class->classSubjects()->create(['subject_id' => $subject->id]);
        $video = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom";
        $upload = $this->actingAs($teacher)->postJson(route('teacher.demo-video-uploads.start', ['return_to' => 'dashboard']), [
            'size' => strlen($video),
            'name' => 'demo.mp4',
        ])->assertCreated()->json();

        $details = [
            'title' => 'Fractions',
            'class_id' => $class->id,
            'class_subject_id' => $offering->id,
            'topic' => 'Equivalent fractions',
            'monthly_teaching_fee' => '450.00',
        ];
        $this->actingAs($otherTeacher)->postJson($upload['finishUrl'], $details)->assertNotFound();
        $this->actingAs($teacher)->postJson($upload['finishUrl'], $details)->assertConflict();

        $chunkBase = substr($upload['chunkUrl'], 0, -1);
        $this->post($chunkBase.'0', [
            'chunk' => UploadedFile::fake()->createWithContent('chunk.bin', 'short'),
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        foreach ([2, 0, 2, 1] as $index) {
            $this->post($chunkBase.$index, [
                'chunk' => UploadedFile::fake()->createWithContent('chunk.bin', substr($video, $index * 8, 8)),
            ], ['Accept' => 'application/json'])->assertNoContent();
        }

        $this->postJson($upload['finishUrl'], $details)->assertCreated()
            ->assertJsonPath('redirect', route('teacher.dashboard'));
        $this->postJson($upload['finishUrl'], $details)->assertCreated()
            ->assertJsonPath('redirect', route('teacher.dashboard'));
        $this->assertSame($video, $disk->get(DemoVideo::sole()->file_path));
        Queue::assertPushed(EncodeDemoVideoStream::class, 1);
        Queue::assertPushed(ReviewDemoVideo::class, 1);
        Queue::assertPushed(ExpireDemoVideoUpload::class, 1);
    }
}
