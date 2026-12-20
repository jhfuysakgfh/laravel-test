<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('live_class_activities')) {
            Schema::create('live_class_activities', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('live_class_id')->constrained()->cascadeOnDelete();
                $table->string('type', 10);
                $table->string('prompt', 500);
                $table->json('options');
                $table->unsignedTinyInteger('correct_option')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('live_class_activity_answers')) {
            Schema::create('live_class_activity_answers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('live_class_activity_id')->constrained()->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedTinyInteger('selected_option');
                $table->timestamps();
                $table->unique(['live_class_activity_id', 'student_id']);
            });
        }

        if (!Schema::hasTable('live_class_attendance')) {
            Schema::create('live_class_attendance', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('live_class_id')->constrained()->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->dateTime('first_check_in_at')->nullable();
                $table->dateTime('second_check_in_at')->nullable();
                $table->timestamps();
                $table->unique(['live_class_id', 'student_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('live_class_attendance');
        Schema::dropIfExists('live_class_activity_answers');
        Schema::dropIfExists('live_class_activities');
    }
};
