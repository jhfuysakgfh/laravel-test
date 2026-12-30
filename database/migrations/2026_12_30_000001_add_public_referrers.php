<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('public_referrers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('referral_code', 20)->unique();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('referred_by_public_referrer_id')->nullable()->constrained('public_referrers')->nullOnDelete();
        });

        Schema::table('referral_rewards', function (Blueprint $table) {
            $table->foreignId('referrer_id')->nullable()->change();
            $table->foreignId('public_referrer_id')->nullable()->after('referrer_id')->constrained('public_referrers')->nullOnDelete();
        });

        Schema::table('referral_withdrawals', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->foreignId('public_referrer_id')->nullable()->after('user_id')->constrained('public_referrers')->nullOnDelete();
        });

        Schema::table('referral_point_transactions', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->foreignId('public_referrer_id')->nullable()->after('user_id')->constrained('public_referrers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('referral_point_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('public_referrer_id');
        });
        Schema::table('referral_withdrawals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('public_referrer_id');
        });
        Schema::table('referral_rewards', function (Blueprint $table) {
            $table->dropConstrainedForeignId('public_referrer_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referred_by_public_referrer_id');
        });
        Schema::dropIfExists('public_referrers');
    }
};
