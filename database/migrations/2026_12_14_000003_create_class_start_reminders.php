<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_start_reminders', function (Blueprint $table) {
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->date('start_date');
            $table->unsignedTinyInteger('days_before');
            $table->timestamp('emailed_at')->nullable();
            $table->primary(['teacher_id', 'student_id', 'start_date', 'days_before'], 'class_reminder_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_start_reminders');
    }
};
