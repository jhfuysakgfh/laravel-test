<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Payment;
use App\Services\BatchPayments;
use App\Services\DemoPayments;
use App\Services\RazorpayMode;
use Illuminate\Support\Facades\DB;

class RazorpayWebhookController extends Controller
{
    public function handle(Request $request)
    {
        // 1. Get the original request body
        $payload = $request->getContent();

        // 2. Get Razorpay's signature
        $signature = $request->header('X-Razorpay-Signature');

        if (!$signature || !config('services.razorpay.webhook_secret')) {
            return response()->json([
                'success' => false,
                'message' => 'Webhook signature is missing.',
            ], 400);
        }

        // 3. Generate our own signature
        $expectedSignature = hash_hmac(
            'sha256',
            $payload,
            config('services.razorpay.webhook_secret')
        );

        // 4. Verify Razorpay's signature
        if (!hash_equals($expectedSignature, $signature)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid webhook signature.',
            ], 400);
        }

        // 5. Decode the verified JSON payload
        $data = json_decode($payload, true);

        if (!is_array($data)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid webhook payload.',
            ], 400);
        }

        // 6. Process payment captured event
        if (($data['event'] ?? null) === 'payment.captured') {

            $entity = $data['payload']['payment']['entity'] ?? null;

            if (!is_array($entity) || empty($entity['id'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment details missing.',
                ], 400);
            }

            $demo = DB::table('demo_test_checkout_orders')->where('is_live', RazorpayMode::live())
                ->where('razorpay_order_id', $entity['order_id'] ?? '')->first();
            if ($demo) {
                DemoPayments::settle($demo, $entity);
                return response()->json(['success' => true]);
            }

            $payment = Payment::where(
                'razorpay_order_id',
                $entity['order_id'] ?? ''
            )->where('is_live', RazorpayMode::live())->first();

            if (!$payment) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment order not found.',
                ], 404);
            }

            // 8. Verify amount and currency
            $expectedAmount = (int) round($payment->amount * 100);

            if (
                (int) ($entity['amount'] ?? 0) !== $expectedAmount ||
                ($entity['currency'] ?? '') !== ($payment->batch_id ? 'INR' : config('services.razorpay.currency')) ||
                ($entity['status'] ?? '') !== 'captured'
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment details do not match.',
                ], 400);
            }

            BatchPayments::capture($payment, $entity);
        }

        return response()->json([
            'success' => true,
            'message' => 'Webhook processed successfully.',
        ]);
    }
}
