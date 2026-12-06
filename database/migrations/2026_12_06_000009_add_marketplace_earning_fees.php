<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_earning_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedSmallInteger('gateway_fee_bps');
            $table->unsignedSmallInteger('gateway_gst_bps');
            $table->unsignedInteger('other_fee_paise');
        });
        DB::table('marketplace_earning_settings')->insert([
            'id' => 1, 'gateway_fee_bps' => 200, 'gateway_gst_bps' => 1800, 'other_fee_paise' => 0,
        ]);

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedInteger('gateway_fee_paise')->nullable();
            $table->unsignedInteger('gateway_gst_paise')->nullable();
            $table->unsignedInteger('other_fee_paise')->nullable();
            $table->string('gateway_fee_source', 12)->nullable();
        });

        // Earlier marketplace payments were also test transactions. Label the standard rates as estimates.
        DB::table('payments')->whereNotNull('batch_id')->select('id', 'amount')->chunkById(500, function ($payments) {
            foreach ($payments as $payment) {
                $gross = (int) round($payment->amount * 100);
                $fee = intdiv($gross * 200 + 5000, 10000);
                DB::table('payments')->where('id', $payment->id)->update([
                    'gateway_fee_paise' => $fee,
                    'gateway_gst_paise' => intdiv($fee * 1800 + 5000, 10000),
                    'other_fee_paise' => 0,
                    'gateway_fee_source' => 'estimate',
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['gateway_fee_paise', 'gateway_gst_paise', 'other_fee_paise', 'gateway_fee_source']);
        });
        Schema::dropIfExists('marketplace_earning_settings');
    }
};
