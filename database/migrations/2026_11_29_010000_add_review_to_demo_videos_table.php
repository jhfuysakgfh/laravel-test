<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_videos', function (Blueprint $table) {
            $table->string('review_status')->default('pending');
            $table->string('review_message')->nullable();
            $table->index(['review_status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('demo_videos', function (Blueprint $table) {
            $table->dropIndex(['review_status', 'id']);
            $table->dropColumn(['review_status', 'review_message']);
        });
    }
};
