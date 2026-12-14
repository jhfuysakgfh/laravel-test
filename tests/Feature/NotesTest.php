<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\Note;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotesTest extends TestCase
{
    use RefreshDatabase;

    public function test_notes_search_preserves_role_visibility_and_searches_literal_title_text(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (range(1, 21) as $number) {
            Note::create([
                'user_id' => $teacher->id,
                'title' => "Percentages 100% Practice {$number}",
                'file_path' => "notes/percentages-{$number}.pdf",
            ]);
        }

        Note::create(['user_id' => $teacher->id, 'title' => 'Percentages 100 Practice', 'file_path' => 'notes/other.pdf']);
        Note::create(['user_id' => $admin->id, 'title' => 'Legacy Percentages 100%', 'file_path' => 'notes/legacy.pdf']);

        $this->actingAs($admin)->get(route('admin.notes.index', ['q' => 'percentages 100%']))
            ->assertOk()
            ->assertSee('q=percentages%20100%25', false)
            ->assertDontSee('Percentages 100 Practice')
            ->assertDontSee('Legacy Percentages 100%');

        $this->actingAs($student)->get(route('student.notes.index', ['q' => 'percentages 100%', 'page' => 2]))
            ->assertOk()
            ->assertSee('Percentages 100% Practice 2')
            ->assertDontSee('Percentages 100 Practice');

        $this->get(route('student.notes.index', ['q' => 'Geometry']))
            ->assertOk()
            ->assertSee('No notes match your search.');

        $this->actingAs($teacher)->get(route('teacher.dashboard', ['q' => 'percentages 100%']))
            ->assertOk()
            ->assertViewHas('uploadCount', 22)
            ->assertSee('Percentages 100% Practice 21')
            ->assertSee('q=percentages%20100%25', false)
            ->assertDontSee('Percentages 100 Practice')
            ->assertDontSee('Legacy Percentages 100%');

        $this->get(route('teacher.notes.index', ['q' => 'Geometry']))
            ->assertOk()
            ->assertViewHas('uploadCount', 22)
            ->assertSee('No uploads match your search.');
    }

    public function test_a_teacher_signs_up_and_uploads_a_note_for_students(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $password = 'Teacher-example-123!';

        $this->post(route('register.submit'), [
            'name' => 'Math Teacher',
            'board' => 'UPSC Board',
            'teacher_terms' => '1',
            'class_start_date' => today('Asia/Kolkata')->toDateString(),
            'email' => 'teacher@example.test',
            'email_code' => $this->signupCode('teacher@example.test'),
            'password' => $password,
            'password_confirmation' => $password,
            'role' => 'teacher',
        ])->assertRedirect(route('teacher.dashboard'))->assertSessionHasNoErrors();

        $class = AcademicClass::create(['name' => 'Class 5', 'grade_number' => 5, 'is_active' => true]);
        $student->forceFill(['preferred_class_id' => $class->id])->save();
        $subject = Subject::create(['name' => 'Mathematics', 'slug' => 'mathematics', 'is_active' => true]);
        $classSubject = $class->classSubjects()->create(['subject_id' => $subject->id]);
        $upload = [
            'title' => 'Counting practice',
            'class_id' => $class->id,
            'class_subject_id' => $classSubject->id,
            'topic' => 'Counting',
            'note' => UploadedFile::fake()->create('counting.pdf', 15, 'application/pdf'),
        ];
        $this->from(route('teacher.notes.index'))->post(route('teacher.notes.store'), array_replace($upload, ['class_id' => 999]))
            ->assertSessionHasErrors('class_subject_id');
        $this->assertDatabaseCount('notes', 0);
        $this->post(route('teacher.notes.store'), $upload)
            ->assertRedirect(route('teacher.notes.index'))->assertSessionHasNoErrors();

        $note = Note::sole();
        $this->assertEquals($classSubject->id, $note->class_subject_id);
        $this->assertSame('Counting', $note->topic);
        Storage::disk('local')->assertExists($note->file_path);
        $this->assertSame('teacher', $note->uploader->role);
        $this->get(route('teacher.dashboard'))->assertOk()
            ->assertSee('Counting practice')
            ->assertSee('Preview selected PDF')
            ->assertSee(route('teacher.notes.preview', $note));
        $this->get(route('teacher.notes.preview', $note))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', "inline; filename=note-{$note->id}.pdf");
        $this->post(route('teacher.logout'))->assertRedirect(route('teacher.login'));

        $this->get(route('student.notes.download', $note))->assertRedirect(route('student.login'));
        $this->get(route('student.notes.preview', $note))->assertRedirect(route('student.login'));
        $this->actingAs($student)->get(route('student.notes.index'))->assertOk()
            ->assertSee('Counting practice')->assertSee('Class 5 · Mathematics · Counting');
        $this->get(route('student.dashboard'))->assertOk()->assertSee('Counting practice');
        $this->get(route('student.notes.download', $note))->assertDownload("note-{$note->id}.pdf");
        $this->get(route('student.notes.preview', $note))->assertOk();
        $otherClass = AcademicClass::create(['name' => 'Class 6', 'grade_number' => 6, 'is_active' => true]);
        $otherStudent = User::factory()->create(['role' => 'student', 'preferred_class_id' => $otherClass->id]);
        $this->actingAs($otherStudent)->get(route('student.dashboard'))->assertOk()->assertDontSee('Counting practice');
        $this->get(route('student.notes.index'))->assertOk()->assertDontSee('Counting practice');
        $this->get(route('student.notes.preview', $note))->assertNotFound();
        $this->get(route('student.notes.download', $note))->assertNotFound();
        $this->post(route('teacher.notes.store'))->assertForbidden();

        Note::create([
            'user_id' => $admin->id,
            'title' => 'Legacy admin note',
            'file_path' => 'notes/legacy.pdf',
        ]);
        $this->actingAs($admin)->get(route('admin.notes.index'))->assertOk()
            ->assertSee('Counting practice')
            ->assertDontSee('Legacy admin note')
            ->assertDontSee('Upload a note');
        $this->get(route('admin.notes.download', $note))->assertDownload("note-{$note->id}.pdf");
        $this->post(route('admin.notes.index'))->assertMethodNotAllowed();
    }

    public function test_teacher_cannot_download_another_teachers_note_or_upload_non_pdf_files(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $note = Note::create([
            'user_id' => $otherTeacher->id,
            'title' => 'Algebra practice',
            'file_path' => 'notes/algebra.pdf',
        ]);

        $this->actingAs($teacher)->get(route('teacher.notes.index'))->assertOk()->assertDontSee('Algebra practice');
        $this->get(route('teacher.notes.download', $note))->assertForbidden();
        $this->get(route('teacher.notes.preview', $note))->assertForbidden();
        $this->from(route('teacher.notes.index'))->post(route('teacher.notes.store'), [
            'title' => 'Invalid upload',
            'note' => UploadedFile::fake()->create('notes.png', 15, 'image/png'),
        ])->assertSessionHasErrors('note');
        $this->assertDatabaseCount('notes', 1);
    }
}
