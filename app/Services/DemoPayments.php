<?php

namespace App\Services;

use App\Models\DemoVideo;
use App\Models\PortalNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DemoPayments
{
    public static function matches(array $payment, string $paymentId, object $order): bool
    {
        return ($payment['id'] ?? null) === $paymentId
            && ($payment['order_id'] ?? null) === $order->razorpay_order_id
            && ($payment['amount'] ?? null) === (int) $order->amount_paise
            && ($payment['currency'] ?? null) === 'INR'
            && ($payment['amount_refunded'] ?? 0) === 0;
    }

    // Both the verified checkout callback and the signed webhook may arrive first.
    public static function settle(object $order, array $payment): void
    {
        $paymentId = $payment['id'] ?? '';
        abort_unless(is_string($paymentId) && preg_match('/^pay_[a-zA-Z0-9]+$/D', $paymentId)
            && self::matches($payment, $paymentId, $order) && ($payment['status'] ?? '') === 'captured', 400);

        DB::transaction(function () use ($order, $paymentId) {
            $orders = DB::table('demo_test_checkout_orders')->where('id', $order->id)
                ->where('is_live', RazorpayMode::live());
            $current = (clone $orders)->lockForUpdate()->first();
            abort_unless($current, 404);
            if ($current->razorpay_payment_id !== null) {
                abort_unless($current->razorpay_payment_id === $paymentId, 409);
                return;
            }

            if ($current->demo_video_id === null) {
                $orders->update(['razorpay_payment_id' => $paymentId, 'verified_at' => now()]);
                PortalNotification::deliver(User::where('role', 'admin'), 'Payment received after demo deletion',
                    "Review Razorpay payment $paymentId for a refund. No subscription was activated.");
                return;
            }

            User::query()->lockForUpdate()->findOrFail($current->student_id);
            $video = DemoVideo::findOrFail($current->demo_video_id);
            $video->applyVerifiedSubscriptionPeriod($current->student_id, (int) $current->amount_paise,
                $current->teacher_fee_paise === null ? null : (int) $current->teacher_fee_paise);
            $orders->update(['razorpay_payment_id' => $paymentId, 'verified_at' => now()]);
            ReferralRewards::qualify((int) $current->student_id, (int) $current->amount_paise);
        }, attempts: 3);
    }
}
