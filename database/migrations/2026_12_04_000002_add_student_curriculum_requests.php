<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('preferred_class_subject_id')->nullable()->constrained('tbl_class_subjects')->nullOnDelete();
        });

        Schema::create('student_curriculum_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('curriculum', 150);
            $table->string('subject', 150);
            $table->string('chapter', 180);
            $table->text('details')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamps();
            $table->index(['student_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_curriculum_requests');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('preferred_class_subject_id');
        });
    }
};
