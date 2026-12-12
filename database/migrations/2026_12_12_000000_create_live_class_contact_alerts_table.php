<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_class_contact_alerts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('live_class_id')->constrained()->cascadeOnDelete();
            $table->string('segment_id', 64);
            $table->string('provider', 20);
            $table->string('category', 60);
            $table->timestamp('created_at');
            $table->unique(['live_class_id', 'provider', 'segment_id'], 'live_class_contact_alerts_segment_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_class_contact_alerts');
    }
};
