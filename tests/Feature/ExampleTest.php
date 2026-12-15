<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\AcademicClass;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_offers_both_student_and_teacher_access(): void
    {
        $class = AcademicClass::firstOrCreate(['grade_number' => 8], ['name' => 'Class 8', 'is_active' => true]);
        $signup = route('register', ['role' => 'student', 'class' => $class->id]);
        $response = $this->get('/');

        $response->assertOk()
            ->assertSeeText('Mobile app coming soon')
            ->assertSee($signup)
            ->assertSeeText('Teach anywhere.')
            ->assertSeeText('Learn everywhere.')
            ->assertSeeText('Every beginner deserves a teacher.')
            ->assertSee('mailto:admin@seekhoza.com')
            ->assertSee(route('password.request'));

        foreach (['student', 'teacher'] as $role) {
            $response->assertSee(route($role.'.register'))
                ->assertSee(route($role.'.login'));
        }

        $this->get($signup)->assertOk()->assertSee('value="'.$class->id.'" selected', false);
    }
}
