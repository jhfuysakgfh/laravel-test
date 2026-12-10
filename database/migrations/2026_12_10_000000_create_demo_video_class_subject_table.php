<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_video_class_subject', function (Blueprint $table) {
            $table->foreignId('demo_video_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_subject_id')->constrained('tbl_class_subjects')->cascadeOnDelete();
            $table->primary(['demo_video_id', 'class_subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_video_class_subject');
    }
};
