<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_videos', function (Blueprint $table) {
            $table->decimal('monthly_teaching_fee', 12, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('demo_videos', function (Blueprint $table) {
            $table->dropColumn('monthly_teaching_fee');
        });
    }
};
