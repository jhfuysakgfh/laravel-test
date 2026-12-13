<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\ClassChat;
use App\Models\ClassSubject;
use App\Models\DemoVideo;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClassChatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_class_chats_open_after_subscription_and_keep_classes_and_teachers_separate(): void
    {
        $disk = Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $classmate = User::factory()->create(['role' => 'student']);
        $otherStudent = User::factory()->create(['role' => 'student']);
        $subject = Subject::create(['name' => 'Math', 'slug' => 'math', 'is_active' => true]);
        $gradeFive = AcademicClass::create(['name' => 'Class 5', 'grade_number' => 5, 'is_active' => true]);
        $gradeSix = AcademicClass::create(['name' => 'Class 6', 'grade_number' => 6, 'is_active' => true]);
        $student->forceFill(['preferred_class_id' => $gradeFive->id])->save();
        $fiveMath = $gradeFive->classSubjects()->create(['subject_id' => $subject->id]);
        $sixMath = $gradeSix->classSubjects()->create(['subject_id' => $subject->id]);
        $demo = $this->approvedDemo($teacher, $fiveMath);
        $secondDemoSameClass = $this->approvedDemo($teacher, $fiveMath);
        $disk->put($demo->file_path, 'video fixture');
        $disk->put($secondDemoSameClass->file_path, 'video fixture');
        $otherClassDemo = $this->approvedDemo($teacher, $sixMath);
        $disk->put($otherClassDemo->file_path, 'video fixture');
        $otherTeacherDemo = $this->approvedDemo($otherTeacher, $fiveMath);
        $classFive = [$teacher->id, $gradeFive->id];
        $classSix = [$teacher->id, $gradeSix->id];
        $otherGroup = [$otherTeacher->id, $gradeFive->id];
        $studentChat = route('student.class-chats.show', $classFive);
        $teacherChat = route('teacher.class-chats.show', $classFive);

        $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk()->assertDontSee($teacherChat);
        $this->get($teacherChat)->assertNotFound();
        $this->actingAs($student)->get($studentChat)->assertNotFound();
        $this->postJson(route('student.class-chats.store', $classFive), ['message' => 'Outside the group'])->assertNotFound();

        $demo->subscriptions()->create(['student_id' => $student->id]);
        $secondDemoSameClass->subscriptions()->create(['student_id' => $student->id]);
        $demo->subscriptions()->create(['student_id' => $classmate->id]);
        $otherClassDemo->subscriptions()->create(['student_id' => $otherStudent->id]);
        $otherTeacherDemo->subscriptions()->create(['student_id' => $otherStudent->id]);
        $this->get(route('student.dashboard'))->assertOk()->assertSee($studentChat);
        $this->get(route('student.class-chats.index'))->assertOk()
            ->assertViewHas('groups', fn ($groups) => $groups->count() === 1);
        $this->get(route('student.class-chats.show', $classSix))->assertNotFound();
        $this->get(route('student.class-chats.show', $otherGroup))->assertNotFound();
        $this->get($studentChat)->assertOk()->assertSee('Ask a question')
            ->assertDontSee('Teacher availability');
        $this->postJson(route('student.class-chats.store', $classFive), ['message' => ' '])->assertUnprocessable();
        $this->postJson(route('student.class-chats.store', $classFive), ['message' => 'Can you explain equivalent fractions?'])
            ->assertCreated();
        $chat = ClassChat::sole();
        $chat->forceFill(['availability' => 'I reply on weekdays, 6–7 p.m. IST.'])->save();
        $question = $chat->messages()->sole();

        $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk()
            ->assertSee($teacherChat)->assertSee(route('teacher.class-chats.show', $classSix));
        $this->get($teacherChat)->assertOk()->assertSee($question->body)->assertDontSee('Update availability');
        $this->get(route('teacher.class-chats.show', $classSix))->assertOk()->assertDontSee($question->body);
        $reply = '<strong>Try drawing equal parts.</strong>';
        $this->post(route('teacher.class-chats.store', $classFive), ['message' => $reply])->assertRedirect($teacherChat);
        $this->get(route('teacher.class-chats.show', $otherGroup))->assertNotFound();

        $this->actingAs($classmate)->get($studentChat)->assertOk()->assertSee($question->body)
            ->assertDontSee($chat->availability)
            ->assertSee(e($reply), false)->assertDontSee($reply, false)->assertDontSee('Update availability');
        $updates = route('student.class-chats.updates', [...$classFive, 'after' => $question->id]);
        $this->getJson($updates)->assertOk()->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.body', $reply)
            ->assertJsonPath('messages.0.isTeacher', true)
            ->assertJsonMissingPath('availability');

        $this->actingAs($otherStudent)->getJson($updates)->assertNotFound();
        $demo->subscriptions()->where('student_id', $classmate->id)->delete();
        $this->actingAs($classmate)->get($studentChat)->assertNotFound();
        $this->getJson($updates)->assertNotFound();
    }

    public function test_an_active_subscription_only_grants_chat_access_for_the_students_class_and_teacher(): void
    {
        $disk = Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $primary = AcademicClass::create(['name' => 'Class 1', 'grade_number' => 1, 'is_active' => true]);
        $preferred = AcademicClass::create(['name' => 'Class 8', 'grade_number' => 8, 'is_active' => true]);
        $student = User::factory()->create(['role' => 'student', 'preferred_class_id' => $preferred->id]);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $subject = Subject::create(['name' => 'Math', 'slug' => 'math', 'is_active' => true]);
        $demo = $this->approvedDemo($teacher, $primary->classSubjects()->create(['subject_id' => $subject->id]));
        $demo->additionalClassSubjects()->attach($preferred->classSubjects()->create(['subject_id' => $subject->id]));
        $subscription = $demo->subscriptions()->create(['student_id' => $student->id]);
        $disk->put($demo->file_path, 'video fixture');

        $allowed = route('student.class-chats.show', [$teacher->id, $preferred->id]);
        $otherClass = [$teacher->id, $primary->id];
        $denied = route('student.class-chats.show', $otherClass);
        $this->actingAs($student)->get(route('student.demo-videos.checkout', $demo))
            ->assertOk()->assertSee('Chat')->assertDontSee('Class 8')->assertSee($allowed)->assertDontSee($denied);
        $this->get(route('student.dashboard'))->assertOk()->assertSee($allowed)->assertDontSee($denied);
        $this->get(route('student.class-chats.index'))->assertOk()
            ->assertViewHas('groups', fn ($groups) => $groups->pluck('class_id')->all() === [$preferred->id]);
        $this->get($allowed)->assertOk()->assertSee($teacher->name)->assertDontSee('Class 8');
        $this->get($denied)->assertNotFound();
        $this->getJson(route('student.class-chats.updates', [...$otherClass, 'after' => 0]))->assertNotFound();
        $this->postJson(route('student.class-chats.store', $otherClass), ['message' => 'A math question'])->assertNotFound();
        $this->get(route('student.class-chats.show', [$otherTeacher->id, $preferred->id]))->assertNotFound();

        $teacherChat = route('teacher.class-chats.show', [$teacher->id, $preferred->id]);
        $this->actingAs($teacher)->get($teacherChat)->assertOk();
        $subscription->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->get($teacherChat)->assertNotFound();
        $this->actingAs($student)->get($allowed)->assertNotFound();
    }

    public function test_contact_sharing_is_blocked_for_teachers_and_students(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $class = AcademicClass::create(['name' => 'Class 5', 'grade_number' => 5, 'is_active' => true]);
        $subject = Subject::create(['name' => 'Math', 'slug' => 'math', 'is_active' => true]);
        $offering = $class->classSubjects()->create(['subject_id' => $subject->id]);
        $this->approvedDemo($teacher, $offering)->subscriptions()->create(['student_id' => $student->id]);
        $group = [$teacher->id, $class->id];

        foreach ([$teacher, $student] as $sender) {
            $this->actingAs($sender);
            $post = route($sender->role.'.class-chats.store', $group);

            foreach ([
                '+91 (98765) 43210',
                'name@example.test',
                'instagram [dot] com/tutor',
                'wa.me/919876543210',
                'https://example.test/tutor',
                'DM me on Telegram',
                'Follow @private_tutor',
                'facebook.com/tutor',
            ] as $message) {
                $this->postJson($post, ['message' => $message])->assertUnprocessable()
                    ->assertJsonValidationErrors('message');
            }

            $this->post($post, [
                'message' => 'Worksheet attached',
                'image' => UploadedFile::fake()->create('photo.png', 1, 'image/png'),
                'document' => UploadedFile::fake()->createWithContent('worksheet.txt', 'Homework'),
            ], ['Accept' => 'application/json'])->assertUnprocessable()
                ->assertJsonValidationErrors(['image', 'document']);
        }

        $this->assertDatabaseCount('class_chat_messages', 0);
        $this->postJson($post, ['message' => 'Read pages 12-14 and solve 2.5 + 3.5.'])->assertCreated();
        $chat = ClassChat::sole();
        $chat->messages()->create([
            'author_id' => $teacher->id,
            'body' => 'Find me at https://example.test/private',
            'document_path' => 'class-chat-documents/old.txt',
            'document_name' => 'old.txt',
        ]);
        $this->get(route('student.class-chats.show', $group))->assertOk()
            ->assertSee('Message hidden because it contains contact information')
            ->assertDontSee('example.test/private')->assertDontSee('old.txt');
        $this->getJson(route('student.class-chats.updates', [...$group, 'after' => 0]))
            ->assertOk()->assertJsonMissingPath('messages.1.document');
        $this->get('/student/class-chats/documents/'.$chat->messages()->latest('id')->firstOrFail()->id)->assertNotFound();
    }

    public function test_attachments_are_scanned_before_storage_and_downloads_require_chat_access(): void
    {
        $disk = Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $class = AcademicClass::create(['name' => 'Class 8', 'grade_number' => 8, 'is_active' => true]);
        $subject = Subject::create(['name' => 'Math', 'slug' => 'math', 'is_active' => true]);
        $offering = $class->classSubjects()->create(['subject_id' => $subject->id]);
        $subscription = $this->approvedDemo($teacher, $offering)->subscriptions()->create(['student_id' => $student->id]);
        $group = [$teacher->id, $class->id];
        $post = route('student.class-chats.store', $group);
        $upload = fn (string $text) => ['document' => UploadedFile::fake()->createWithContent('worksheet.txt', $text)];
        $this->actingAs($student)->postJson($post, $upload('Solve x + 1 = 2.'))
            ->assertUnprocessable()->assertJsonValidationErrors('document');

        config(['chat-attachments.scanner' => 'clamscan']);
        Process::fake(['clamscan*' => Process::result(exitCode: 1)]);
        $this->postJson($post, $upload('Solve x + 1 = 2.'))->assertUnprocessable()
            ->assertJsonPath('errors.document.0', 'This attachment failed the malware check.');
        Process::fake(['clamscan*' => Process::result(exitCode: 2)]);
        $this->postJson($post, $upload('Solve x + 1 = 2.'))->assertUnprocessable();
        Process::fake(['clamscan*' => Process::result()]);
        $this->postJson($post, $upload('Email teacher@example.test'))->assertUnprocessable();
        $this->assertDatabaseCount('class_chat_messages', 0);
        $this->assertSame([], $disk->allFiles());

        $this->postJson($post, $upload('Solve x + 1 = 2.'))->assertCreated();
        $message = ClassChat::sole()->messages()->sole();
        $disk->assertExists($message->document_path);
        $download = route('student.class-chats.attachments.download', [...$group, $message->id]);
        $this->getJson(route('student.class-chats.updates', [...$group, 'after' => 0]))
            ->assertJsonPath('messages.0.attachmentUrl', $download);
        $this->get($download)->assertOk()->assertDownload('chat-attachment.txt');

        $photo = fn () => ['image' => UploadedFile::fake()->createWithContent(
            'worksheet.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR+8AAAAASUVORK5CYII=')
        )];
        config(['chat-attachments.scanner' => null]);
        $this->postJson($post, ['image' => UploadedFile::fake()->createWithContent('fake.png', 'not a photo')])
            ->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->postJson($post, $photo())->assertCreated();
        $image = ClassChat::sole()->messages()->latest('id')->firstOrFail();
        $disk->assertExists($image->document_path);
        $preview = route('student.class-chats.attachments.download', [...$group, $image->id]).'?preview=1';
        $this->get($preview)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('student.class-chats.show', $group))->assertSee('Attach image')->assertSee($preview);
        $this->getJson(route('student.class-chats.updates', [...$group, 'after' => $message->id]))
            ->assertJsonPath('messages.0.isImage', true);
        $this->actingAs($teacher)->get(route('teacher.class-chats.attachments.download', [...$group, $image->id]).'?preview=1')
            ->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs($student);
        $this->postJson($post, ['image' => UploadedFile::fake()->createWithContent(
            'example.webp', base64_decode('UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEADsD+JaQAA3AAAAAA')
        )])->assertCreated();
        $webp = ClassChat::sole()->messages()->latest('id')->firstOrFail();
        $this->get(route('student.class-chats.attachments.download', [...$group, $webp->id]).'?preview=1')
            ->assertOk()->assertHeader('Content-Type', 'image/webp');

        $subscription->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->get($download)->assertNotFound();
        $this->get($preview)->assertNotFound();
    }

    private function approvedDemo(User $teacher, ClassSubject $offering): DemoVideo
    {
        $demo = DemoVideo::create([
            'user_id' => $teacher->id,
            'class_subject_id' => $offering->id,
            'title' => 'Math demo',
            'file_path' => 'demo-videos/'.Str::uuid().'.mp4',
        ]);
        $demo->forceFill(['review_status' => DemoVideo::APPROVED])->save();

        return $demo;
    }
}
