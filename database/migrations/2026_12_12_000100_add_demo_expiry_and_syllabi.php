<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_video_subscriptions', function (Blueprint $table): void {
            $table->timestamp('expires_at')->nullable();
            $table->index(['student_id', 'expires_at']);
        });
        DB::table('demo_video_subscriptions')->update(['expires_at' => now()->addMonthNoOverflow()]);

        Schema::table('demo_videos', fn (Blueprint $table) => $table->string('syllabus_path')->nullable());

        Schema::create('student_syllabus_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 150);
            $table->string('path');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_syllabus_requests');
        Schema::table('demo_videos', fn (Blueprint $table) => $table->dropColumn('syllabus_path'));
        Schema::table('demo_video_subscriptions', function (Blueprint $table): void {
            $table->dropIndex(['student_id', 'expires_at']);
            $table->dropColumn('expires_at');
        });
    }
};
