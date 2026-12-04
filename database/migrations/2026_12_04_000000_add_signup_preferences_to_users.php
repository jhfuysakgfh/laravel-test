<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('preferred_class_id')->nullable()->constrained('tbl_classes')->nullOnDelete();
            $table->foreignId('teaching_subject_id')->nullable()->constrained('tbl_subjects')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('preferred_class_id');
            $table->dropConstrainedForeignId('teaching_subject_id');
        });
    }
};
