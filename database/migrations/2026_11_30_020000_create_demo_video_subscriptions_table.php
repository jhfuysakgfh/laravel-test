<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_video_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demo_video_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['demo_video_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_video_subscriptions');
    }
};
