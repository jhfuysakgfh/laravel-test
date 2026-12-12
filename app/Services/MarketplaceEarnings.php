<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class MarketplaceEarnings
{
    private const PLATFORM_FEE_PER_SIDE_BPS = 1000;

    public const PLATFORM_COMMISSION_BPS = 2 * self::PLATFORM_FEE_PER_SIDE_BPS;

    public static function settings(): object
    {
        return DB::table('marketplace_earning_settings')->find(1);
    }

    public static function platformFeePerSide(int $teacherFee): int
    {
        return self::applyRate($teacherFee, self::PLATFORM_FEE_PER_SIDE_BPS);
    }

    public static function studentTotal(int $teacherFee): int
    {
        return $teacherFee + self::platformFeePerSide($teacherFee);
    }

    public static function estimateFees(int $gross, object $settings): array
    {
        $fee = self::applyRate($gross, (int) $settings->gateway_fee_bps);

        return [
            'gateway_fee_paise' => $fee,
            'gateway_gst_paise' => self::applyRate($fee, (int) $settings->gateway_gst_bps),
            'other_fee_paise' => $gross > 0 ? (int) $settings->other_fee_paise : 0,
            'gateway_fee_source' => 'estimate',
        ];
    }

    public static function reportedFees(array $gatewayPayment): array
    {
        $inclusiveFee = $gatewayPayment['fee'] ?? null;
        $gst = $gatewayPayment['tax'] ?? null;
        if (!is_int($inclusiveFee) || !is_int($gst) || $gst < 0 || $inclusiveFee < $gst) {
            return [];
        }

        return [
            'gateway_fee_paise' => $inclusiveFee - $gst,
            'gateway_gst_paise' => $gst,
            'gateway_fee_source' => 'razorpay',
        ];
    }

    private static function applyRate(int $amount, int $basisPoints): int
    {
        return intdiv($amount * $basisPoints + 5000, 10000);
    }
}
