<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_payout_accounts', function (Blueprint $table): void {
            $table->foreignId('teacher_id')->primary()->constrained('users')->restrictOnDelete();
            $table->uuid('version');
            $table->text('bank_details');
            $table->char('last_four', 4);
            $table->string('status', 20);
            $table->string('review_note', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_payouts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->restrictOnDelete();
            $table->date('period');
            $table->string('reconciliation_reference', 100)->unique();
            $table->unsignedBigInteger('gross_paise');
            $table->unsignedBigInteger('commission_paise');
            $table->unsignedBigInteger('fees_paise');
            $table->unsignedBigInteger('deductions_paise');
            $table->unsignedBigInteger('net_paise');
            $table->string('status', 20);
            $table->uuid('account_version')->nullable();
            $table->char('account_last_four', 4)->nullable();
            $table->string('transfer_reference', 100)->nullable()->unique();
            $table->string('failure_note', 255)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->unique(['teacher_id', 'period']);
        });

        Schema::create('teacher_payout_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('payout_id')->nullable()->constrained('teacher_payouts')->restrictOnDelete();
            $table->uuid('account_version')->nullable();
            $table->string('action', 30);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_payout_events');
        Schema::dropIfExists('teacher_payouts');
        Schema::dropIfExists('teacher_payout_accounts');
    }
};
