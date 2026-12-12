<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_calendar_connections', function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('google_subject');
            $table->text('refresh_token');
            $table->timestamps();
        });

        Schema::table('live_classes', function (Blueprint $table): void {
            $table->string('google_calendar_event_id', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('live_classes', function (Blueprint $table): void {
            $table->dropUnique(['google_calendar_event_id']);
            $table->dropColumn('google_calendar_event_id');
        });
        Schema::dropIfExists('google_calendar_connections');
    }
};
