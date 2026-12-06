<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_test_checkout_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('amount_paise')->change();
        });
    }

    public function down(): void
    {
        Schema::table('demo_test_checkout_orders', function (Blueprint $table) {
            $table->unsignedInteger('amount_paise')->change();
        });
    }
};
