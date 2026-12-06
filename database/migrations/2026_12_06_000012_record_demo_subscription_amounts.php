<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_video_subscriptions', function (Blueprint $table) {
            $table->unsignedBigInteger('listed_price_paise')->nullable();
            $table->unsignedBigInteger('charged_paise')->default(0);
            $table->unsignedBigInteger('platform_share_paise')->default(0);
            $table->bigInteger('teacher_net_paise')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('demo_video_subscriptions', function (Blueprint $table) {
            $table->dropColumn(['listed_price_paise', 'charged_paise', 'platform_share_paise', 'teacher_net_paise']);
        });
    }
};
