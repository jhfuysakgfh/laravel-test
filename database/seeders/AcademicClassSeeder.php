<?php

namespace Database\Seeders;

use App\Models\AcademicClass;
use App\Models\ClassSubject;
use App\Models\Subject;
use Illuminate\Database\Seeder;

class AcademicClassSeeder extends Seeder
{
    public function run(): void
    {
        for ($grade = 1; $grade <= 12; $grade++) {
            AcademicClass::firstOrCreate(
                ['grade_number' => $grade],
                [
                    'name' => 'Class '.$grade,
                    'description' => 'Learning curriculum for Class '.$grade,
                    'is_active' => true,
                ]
            );
        }

        $classes = AcademicClass::all();
        $subjects = [
            'english' => 'English',
            'hindi' => 'Hindi',
            'mathematics' => 'Mathematics',
            'evs' => 'Environmental Studies',
        ];

        foreach ($subjects as $slug => $name) {
            $subject = Subject::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'language' => 'both', 'description' => $name.' subject', 'is_active' => true],
            );

            foreach ($classes as $class) {
                ClassSubject::firstOrCreate(['class_id' => $class->id, 'subject_id' => $subject->id]);
            }
        }
    }
}
