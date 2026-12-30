<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('public_referrers', function (Blueprint $table) {
            $table->string('password')->nullable()->after('referral_code');
            $table->foreignId('linked_user_id')->nullable()->unique()->after('password')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('public_referrers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('linked_user_id');
            $table->dropColumn('password');
        });
    }
};
