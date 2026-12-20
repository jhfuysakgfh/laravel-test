<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('note_folders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 100);
            $table->timestamps();
            $table->unique(['user_id', 'name']);
        });

        Schema::table('notes', function (Blueprint $table): void {
            $table->foreignId('folder_id')->nullable()->after('user_id')->constrained('note_folders')->nullOnDelete();
            $table->index(['user_id', 'folder_id']);
        });
    }

    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'folder_id']);
            $table->dropConstrainedForeignId('folder_id');
        });
        Schema::dropIfExists('note_folders');
    }
};
