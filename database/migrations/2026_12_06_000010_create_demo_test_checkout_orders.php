<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_test_checkout_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demo_video_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('razorpay_order_id')->unique();
            $table->unsignedInteger('amount_paise');
            $table->string('razorpay_payment_id')->nullable()->unique();
            $table->timestamp('created_at');
            $table->timestamp('verified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_test_checkout_orders');
    }
};
