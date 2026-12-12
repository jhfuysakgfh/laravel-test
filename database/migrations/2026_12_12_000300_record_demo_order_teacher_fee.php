<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_test_checkout_orders', fn (Blueprint $table) => $table->unsignedBigInteger('teacher_fee_paise')->nullable());
    }

    public function down(): void
    {
        Schema::table('demo_test_checkout_orders', fn (Blueprint $table) => $table->dropColumn('teacher_fee_paise'));
    }
};
