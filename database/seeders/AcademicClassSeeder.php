<?php

namespace Database\Seeders;

use App\Models\AcademicClass;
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
    }
}
