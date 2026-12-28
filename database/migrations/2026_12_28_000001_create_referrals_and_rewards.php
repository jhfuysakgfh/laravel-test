<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('referral_code', 20)->nullable()->unique();
            $table->foreignId('referred_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('referral_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referred_student_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('points')->default(100);
            $table->string('status')->default('pending');
            $table->dateTime('qualified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('referral_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('points');
            $table->unsignedInteger('amount_paise');
            $table->text('payout_details');
            $table->string('status')->default('pending');
            $table->text('admin_note')->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('referral_point_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referral_reward_id')->nullable()->unique()->constrained('referral_rewards')->nullOnDelete();
            $table->foreignId('withdrawal_id')->nullable()->unique()->constrained('referral_withdrawals')->nullOnDelete();
            $table->integer('points');
            $table->string('kind', 30);
            $table->string('description');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_point_transactions');
        Schema::dropIfExists('referral_withdrawals');
        Schema::dropIfExists('referral_rewards');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referred_by');
            $table->dropUnique(['referral_code']);
            $table->dropColumn('referral_code');
        });
    }
};
