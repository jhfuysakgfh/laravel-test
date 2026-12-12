<?php

namespace Tests\Feature;

use App\Models\DemoVideo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SyllabusTest extends TestCase
{
    use RefreshDatabase;

    public function test_teachers_can_attach_optional_syllabi_and_students_see_them_on_approved_demos(): void
    {
        $disk = Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $video = DemoVideo::create(['user_id' => $teacher->id, 'title' => 'Fractions', 'file_path' => 'demo-videos/fractions.mp4']);
        $disk->put($video->file_path, 'fixture');

        $upload = route('teacher.demo-videos.syllabus.store', $video);
        $download = route('student.demo-videos.syllabus', $video);
        $this->actingAs($otherTeacher)->put($upload, ['syllabus' => $this->pdf()])->assertNotFound();
        $this->actingAs($teacher)->put($upload, ['syllabus' => $this->pdf()])->assertRedirect()->assertSessionHasNoErrors();
        $disk->assertExists($video->refresh()->syllabus_path);
        $this->actingAs($student)->get($download)->assertNotFound();

        $video->forceFill(['review_status' => DemoVideo::APPROVED])->save();
        $this->get(route('student.dashboard'))->assertOk()->assertSee($download);
        $this->get($download)->assertDownload('demo-syllabus.pdf');
        $this->actingAs($teacher)->delete(route('teacher.demo-videos.syllabus.remove', $video))->assertRedirect();
        $disk->assertMissing($video->syllabus_path);
        $this->actingAs($student)->get($download)->assertNotFound();
    }

    public function test_student_syllabi_are_visible_to_all_teachers_and_private_from_other_students(): void
    {
        Storage::fake('local');
        $student = User::factory()->create(['role' => 'student']);
        $otherStudent = User::factory()->create(['role' => 'student']);
        $this->actingAs($student)->post(route('student.syllabi.store'), [
            'title' => 'Grade 8 algebra', 'syllabus' => $this->pdf(),
        ])->assertRedirectToRoute('student.syllabi.index');

        $id = DB::table('student_syllabus_requests')->value('id');
        $this->get(route('student.syllabi.download', $id))->assertDownload('requested-syllabus.pdf');
        $this->actingAs($otherStudent)->get(route('student.syllabi.download', $id))->assertNotFound();
        foreach (User::factory()->count(2)->create(['role' => 'teacher']) as $teacher) {
            $this->actingAs($teacher)->get(route('teacher.syllabi.index'))->assertOk()
                ->assertSee('Grade 8 algebra')->assertDontSee($student->email);
            $this->get(route('teacher.syllabi.download', $id))->assertDownload('requested-syllabus.pdf');
        }
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('syllabus.pdf', "%PDF-1.4\n%%EOF\n");
    }
}
