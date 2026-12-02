<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_videos', function (Blueprint $table) {
            $table->foreignId('class_subject_id')->nullable()->constrained('tbl_class_subjects')->nullOnDelete();
            $table->string('topic', 150)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('demo_videos', function (Blueprint $table) {
            $table->dropForeign(['class_subject_id']);
        });
        Schema::table('demo_videos', function (Blueprint $table) {
            $table->dropColumn(['class_subject_id', 'topic']);
        });
    }
};
