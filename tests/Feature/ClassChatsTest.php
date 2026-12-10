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
        $fiveMath = $gradeFive->classSubjects()->create(['subject_id' => $subject->id]);
        $sixMath = $gradeSix->classSubjects()->create(['subject_id' => $subject->id]);
        $demo = $this->approvedDemo($teacher, $fiveMath);
        $secondDemoSameClass = $this->approvedDemo($teacher, $fiveMath);
        $disk->put($demo->file_path, 'video fixture');
        $disk->put($secondDemoSameClass->file_path, 'video fixture');
        $otherClassDemo = $this->approvedDemo($teacher, $sixMath);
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

        $this->post(route('student.demo-videos.subscribe', $demo))->assertRedirect();
        $this->post(route('student.demo-videos.subscribe', $secondDemoSameClass))->assertRedirect();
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

    public function test_class_members_can_share_images_with_or_without_a_caption(): void
    {
        $disk = Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $outsider = User::factory()->create(['role' => 'student']);
        $subject = Subject::create(['name' => 'Math', 'slug' => 'math', 'is_active' => true]);
        $class = AcademicClass::create(['name' => 'Class 5', 'grade_number' => 5, 'is_active' => true]);
        $offering = $class->classSubjects()->create(['subject_id' => $subject->id]);
        $this->approvedDemo($teacher, $offering)->subscriptions()->create(['student_id' => $student->id]);
        $group = [$teacher->id, $class->id];
        $studentPost = route('student.class-chats.store', $group);
        $json = ['Accept' => 'application/json'];
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jrdoAAAAASUVORK5CYII=', true);

        $this->actingAs($student)->get(route('student.class-chats.show', $group))->assertOk()
            ->assertSee('Attach file')->assertSee('Photo')->assertSee('Document');
        $this->post($studentPost, [
            'image' => UploadedFile::fake()->createWithContent('unsafe.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
        ], $json)->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->post($studentPost, [
            'image' => UploadedFile::fake()->createWithContent('large.png', $png)->size(10 * 1024 + 1),
        ], $json)->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->assertDatabaseCount('class_chat_messages', 0);

        $this->post($studentPost, [
            'image' => UploadedFile::fake()->createWithContent('question.png', $png),
        ], $json)->assertCreated();
        $chat = ClassChat::sole();
        $question = $chat->messages()->sole();
        $this->assertSame('', $question->body);
        $disk->assertExists($question->image_path);
        $this->assertStringStartsWith('class-chat-images/', $question->image_path);
        $teacherImage = route('teacher.class-chats.image', $question);
        $studentImage = route('student.class-chats.image', $question);

        $this->actingAs($outsider)->get($studentImage)->assertNotFound();
        $this->actingAs($teacher)->get($teacherImage)->assertOk()
            ->assertHeader('Content-Type', 'image/png')->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('teacher.class-chats.show', $group))->assertOk()->assertSee($teacherImage);
        $this->post(route('teacher.class-chats.store', $group), [
            'message' => 'Here is a diagram.',
            'image' => UploadedFile::fake()->createWithContent('reply.png', $png),
        ], $json)->assertCreated();
        $reply = $chat->messages()->latest('id')->firstOrFail();
        $this->actingAs($student)->getJson(route('student.class-chats.updates', [...$group, 'after' => $question->id]))
            ->assertOk()->assertJsonPath('messages.0.body', 'Here is a diagram.')
            ->assertJsonPath('messages.0.image', route('student.class-chats.image', $reply));
        $this->get(route('student.class-chats.image', $reply))->assertOk();
    }

    public function test_class_members_can_download_documents_from_their_chat(): void
    {
        $disk = Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $outsider = User::factory()->create(['role' => 'student']);
        $class = AcademicClass::create(['name' => 'Class 6', 'grade_number' => 6, 'is_active' => true]);
        $subject = Subject::create(['name' => 'Math', 'slug' => 'math', 'is_active' => true]);
        $offering = $class->classSubjects()->create(['subject_id' => $subject->id]);
        $this->approvedDemo($teacher, $offering)->subscriptions()->create(['student_id' => $student->id]);
        $group = [$teacher->id, $class->id];
        $pdf = "%PDF-1.4\n%%EOF\n";
        $json = ['Accept' => 'application/json'];

        $this->actingAs($teacher)->post(route('teacher.class-chats.store', $group), [
            'document' => UploadedFile::fake()->createWithContent('worksheet.pdf', $pdf),
            'message' => 'Please review this worksheet.',
        ], $json)->assertCreated();

        $message = ClassChat::sole()->messages()->sole();
        $download = route('student.class-chats.document', $message);
        $disk->assertExists($message->document_path);
        $this->actingAs($outsider)->get($download)->assertNotFound();
        $this->actingAs($student)->get($download)
            ->assertDownload('worksheet.pdf')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Content-Type', 'application/octet-stream');
        $this->get(route('student.class-chats.show', $group))->assertOk()
            ->assertSee('worksheet.pdf')->assertSee($download)->assertSee('Download document');
        $this->getJson(route('student.class-chats.updates', [...$group, 'after' => 0]))->assertOk()
            ->assertJsonPath('messages.0.document.url', $download)
            ->assertJsonPath('messages.0.document.name', 'worksheet.pdf');

        $post = route('student.class-chats.store', $group);
        $this->post($post, [
            'document' => UploadedFile::fake()->createWithContent('script.html', '<script>alert(1)</script>'),
        ], $json)->assertUnprocessable()->assertJsonValidationErrors('document');
        $this->post($post, [
            'image' => UploadedFile::fake()->create('question.png', 1, 'image/png'),
            'document' => UploadedFile::fake()->createWithContent('worksheet.pdf', $pdf),
        ], $json)->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->post($post, [
            'document' => UploadedFile::fake()->createWithContent('answers.txt', 'My answers'),
        ], $json)->assertCreated();
        $this->assertDatabaseCount('class_chat_messages', 2);
        $this->assertSame('', ClassChat::sole()->messages()->latest('id')->first()->body);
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
