<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BatchPayments
{
    public static function capture(Payment $payment, array $gatewayPayment): void
    {
        DB::transaction(function () use ($payment, $gatewayPayment) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $fees = $payment->batch_id ? MarketplaceEarnings::reportedFees($gatewayPayment) : [];
            if ($payment->batch_id && $fees === [] && $payment->gateway_fee_source === null) {
                $fees = MarketplaceEarnings::estimateFees((int) round($payment->amount * 100), MarketplaceEarnings::settings());
            }
            if ($payment->status === 'paid') {
                if ($fees !== [] && $payment->razorpay_payment_id === $gatewayPayment['id']
                    && $payment->gateway_fee_source !== 'razorpay') {
                    $payment->forceFill($fees)->save();
                }

                return;
            }

            if ($payment->batch_id) {
                User::query()->lockForUpdate()->findOrFail($payment->user_id);
                $batch = DB::table('course_batches')->find($payment->batch_id);
                $key = ['batch_id' => $batch->id, 'student_id' => $payment->user_id];
                $subscription = DB::table('batch_subscriptions')->where($key)->first();
                $now = now();
                $teacherDay = DB::table('marketplace_courses as c')->join('users as t', 't.id', '=', 'c.teacher_id')
                    ->where('c.id', $batch->course_id)->value('t.class_start_date');
                $closing = Carbon::parse($batch->ends_on, 'Asia/Kolkata')->addDay()->setTimezone(config('app.timezone'));
                $renewing = $subscription && Carbon::parse($subscription->expires_at)->gt($now);
                $start = $renewing ? Carbon::parse($subscription->starts_at) : SubscriptionPeriod::start($teacherDay, $batch->starts_on);
                $renewFrom = $renewing ? Carbon::parse($subscription->expires_at) : $start->copy();
                $expiry = SubscriptionPeriod::end($renewFrom)->min($closing);

                if ($expiry->gt($start)) {
                    DB::table('batch_subscriptions')->updateOrInsert($key, ['starts_at' => $start, 'expires_at' => $expiry]);
                }
            }

            $payment->forceFill([
                'razorpay_payment_id' => $gatewayPayment['id'],
                'method' => $gatewayPayment['method'] ?? null,
                'captured_at' => now(),
                'status' => 'paid',
            ] + $fees)->save();
            if ($payment->batch_id) {
                ReferralRewards::qualify((int) $payment->user_id, (int) round((float) $payment->amount * 100));
            }
        }, 3);
    }

    public static function activeFor(int $studentId)
    {
        return DB::table('batch_subscriptions')->where('student_id', $studentId)
            ->where('starts_at', '<=', now())->where('expires_at', '>', now());
    }
}
