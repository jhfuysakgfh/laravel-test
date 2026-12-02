
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_ai_video_scenes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('generation_id')
                ->constrained('tbl_ai_video_generations')
                ->cascadeOnDelete();

            $table->unsignedInteger('scene_number');

            $table->string('scene_type', 50)->default('explanation');

            $table->string('title');

            $table->text('visual_prompt')->nullable();

            $table->longText('narration_text')->nullable();

            $table->string('image_path')->nullable();

            $table->string('audio_path')->nullable();

            $table->string('video_clip_path')->nullable();

            $table->unsignedInteger('duration_seconds')->default(10);

            $table->string('status', 30)->default('pending');

            $table->json('generation_settings')->nullable();

            $table->text('error_message')->nullable();

            $table->timestamps();

            $table->unique(
                ['generation_id', 'scene_number'],
                'ai_video_scene_generation_number_unique'
            );

            $table->index(['generation_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_ai_video_scenes');
    }
};
