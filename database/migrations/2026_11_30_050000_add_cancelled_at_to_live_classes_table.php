<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('live_classes', fn (Blueprint $table) => $table->dateTime('cancelled_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('live_classes', fn (Blueprint $table) => $table->dropColumn('cancelled_at'));
    }
};
