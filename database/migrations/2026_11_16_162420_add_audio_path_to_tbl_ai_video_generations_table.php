
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_ai_video_generations', function (Blueprint $table) {
            $table->string('audio_path')->nullable()->after('output_path');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_ai_video_generations', function (Blueprint $table) {
            $table->dropColumn('audio_path');
        });
    }
};
