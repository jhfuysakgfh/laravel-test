<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curriculum_request_demos', function (Blueprint $table) {
            $table->foreignId('request_id')->constrained('student_curriculum_requests')->cascadeOnDelete();
            $table->foreignId('demo_video_id')->constrained()->cascadeOnDelete();
            $table->primary(['request_id', 'demo_video_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curriculum_request_demos');
    }
};
