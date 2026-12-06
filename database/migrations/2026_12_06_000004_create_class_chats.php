<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_chats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('tbl_classes')->cascadeOnDelete();
            $table->string('availability', 500)->nullable();
            $table->timestamps();
            $table->unique(['teacher_id', 'class_id']);
        });

        Schema::create('class_chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_chat_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->index(['class_chat_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_chat_messages');
        Schema::dropIfExists('class_chats');
    }
};
