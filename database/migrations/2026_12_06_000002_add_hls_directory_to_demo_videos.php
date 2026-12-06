<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_videos', function (Blueprint $table) {
            $table->string('hls_directory')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('demo_videos', function (Blueprint $table) {
            $table->dropColumn('hls_directory');
        });
    }
};
