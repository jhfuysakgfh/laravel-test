<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_test_checkout_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('demo_video_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('demo_test_checkout_orders')->whereNull('demo_video_id')->exists()) {
            throw new RuntimeException('Detached payment records must be retained.');
        }
        Schema::table('demo_test_checkout_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('demo_video_id')->nullable(false)->change();
        });
    }
};
