<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curricula', function (Blueprint $table) {
            $table->id();
            $table->string('board', 80);
            $table->unsignedTinyInteger('grade');
            $table->string('subject', 100);
            $table->string('academic_session', 9);
            $table->string('variant', 80)->default('');
            $table->unsignedSmallInteger('version');
            $table->string('source_url', 2048);
            $table->text('syllabus');
            $table->unique(['board', 'grade', 'subject', 'academic_session', 'variant', 'version'], 'curricula_identity');
        });

        Schema::create('marketplace_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users');
            $table->foreignId('curriculum_id')->constrained('curricula');
            $table->string('title');
            $table->text('description');
            $table->string('language');
            $table->text('coverage');
            $table->unsignedInteger('monthly_paise');
            $table->unsignedSmallInteger('commission_bps')->default(2000);
            $table->string('status')->default('pending');
        });

        Schema::create('curriculum_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users');
            $table->string('title', 150);
            $table->string('source_url', 2048);
            $table->text('syllabus');
            $table->string('status')->default('pending');
        });

        Schema::create('course_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('marketplace_courses');
            $table->string('name');
            $table->date('starts_on');
            $table->date('ends_on');
        });

        Schema::create('batch_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('course_batches');
            $table->foreignId('student_id')->constrained('users');
            $table->dateTime('starts_at');
            $table->dateTime('expires_at');
            $table->unique(['batch_id', 'student_id']);
        });

        Schema::create('batch_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('course_batches');
            $table->string('topic');
            $table->string('meeting_url', 2048);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->dateTime('cancelled_at')->nullable();
            $table->dateTime('completed_at')->nullable();
        });

        Schema::create('course_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('marketplace_courses');
            $table->string('kind');
            $table->string('title');
            $table->string('topic');
            $table->string('path');
            $table->string('status')->default('pending');
        });

        Schema::create('student_academic_preferences', function (Blueprint $table) {
            $table->foreignId('student_id')->primary()->constrained('users');
            $table->foreignId('curriculum_id')->constrained('curricula');
            $table->string('medium')->nullable();
            $table->string('language')->nullable();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('batch_id')->nullable()->constrained('course_batches');
            $table->unsignedSmallInteger('commission_bps')->nullable();
            $table->unsignedInteger('commission_paise')->nullable();
            $table->unsignedInteger('teacher_paise')->nullable();
            $table->dateTime('captured_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('batch_id');
            $table->dropColumn(['commission_bps', 'commission_paise', 'teacher_paise', 'captured_at']);
        });

        Schema::dropIfExists('student_academic_preferences');
        Schema::dropIfExists('course_resources');
        Schema::dropIfExists('batch_sessions');
        Schema::dropIfExists('batch_subscriptions');
        Schema::dropIfExists('course_batches');
        Schema::dropIfExists('marketplace_courses');
        Schema::dropIfExists('curriculum_requests');
        Schema::dropIfExists('curricula');
    }
};
