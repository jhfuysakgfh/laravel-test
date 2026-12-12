<?php

namespace App\Http\Controllers;

use App\Models\DemoVideo;
use App\Models\User;
use App\Services\MarketplaceEarnings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class DemoTestCheckoutController extends Controller
{
    private const MINIMUM_ORDER_PAISE = 100;

    public function show(Request $request, DemoVideo $demoVideo)
    {
        abort_unless($demoVideo->review_status === DemoVideo::APPROVED && $demoVideo->hasMedia(), 404);

        $user = $request->user();
        $video = $demoVideo->load('uploader:id,name', 'classSubject.academicClass.board', 'classSubject.subject', 'additionalClassSubjects.academicClass');
        $subscription = $video->subscriptions()->where('student_id', $user->id)->first();
        $isSubscribed = $subscription !== null && ($subscription->expires_at === null || $subscription->expires_at->isFuture());
        $canCheckout = $subscription === null || $subscription->canRenew();
        $listedPrice = $canCheckout ? $video->studentPriceInPaise() : $subscription->listed_price_paise;
        $hasPayablePrice = ($listedPrice ?? 0) >= self::MINIMUM_ORDER_PAISE;
        $checkoutAvailable = $hasPayablePrice && $this->hasTestCredentials();

        return view('demo-videos.checkout', compact('user', 'video', 'isSubscribed', 'canCheckout', 'listedPrice', 'subscription', 'checkoutAvailable', 'hasPayablePrice'));
    }

    public function order(Request $request, DemoVideo $demoVideo)
    {
        abort_unless($demoVideo->review_status === DemoVideo::APPROVED && $demoVideo->hasMedia(), 404);
        $subscription = $demoVideo->subscriptions()->where('student_id', $request->user()->id)->first();
        abort_if($subscription && !$subscription->canRenew(),
            409, 'Your subscription is already active.');
        $teacherFee = $demoVideo->listedPriceInPaise() ?? 0;
        $amount = MarketplaceEarnings::studentTotal($teacherFee);
        abort_if($amount < self::MINIMUM_ORDER_PAISE, 422, 'Razorpay Checkout needs a listed price of at least ₹1.00.');

        $order = $this->send('POST', 'orders', [
            'amount' => $amount,
            'currency' => 'INR',
            'receipt' => 'demo_'.Str::ulid(),
            'partial_payment' => false,
        ]);
        abort_unless(is_string($order['id'] ?? null) && str_starts_with($order['id'], 'order_')
            && ($order['amount'] ?? null) === $amount && ($order['currency'] ?? null) === 'INR',
            502, 'Razorpay returned unexpected order details.');

        DB::table('demo_test_checkout_orders')->insert([
            'demo_video_id' => $demoVideo->id,
            'student_id' => $request->user()->id,
            'razorpay_order_id' => $order['id'],
            'amount_paise' => $amount,
            'teacher_fee_paise' => $teacherFee,
            'created_at' => now(),
        ]);

        return response()->json([
            'key' => config('services.razorpay.demo_test_key'),
            'order_id' => $order['id'],
            'amount' => $amount,
            'currency' => 'INR',
            'name' => config('app.name'),
            'description' => $demoVideo->title,
        ], 201);
    }

    public function verify(Request $request, DemoVideo $demoVideo)
    {
        abort_unless($demoVideo->review_status === DemoVideo::APPROVED, 404);
        abort_unless($this->hasTestCredentials(), 503, 'Razorpay Checkout is currently unavailable.');
        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'max:80', 'regex:/\Aorder_[a-zA-Z0-9]+\z/'],
            'razorpay_payment_id' => ['required', 'string', 'max:80', 'regex:/\Apay_[a-zA-Z0-9]+\z/'],
            'razorpay_signature' => ['required', 'string', 'regex:/\A[0-9a-f]{64}\z/'],
        ]);

        $studentId = $request->user()->id;
        $paymentId = $data['razorpay_payment_id'];
        $order = DB::table('demo_test_checkout_orders')->where('demo_video_id', $demoVideo->id)
            ->where('student_id', $studentId)->where('razorpay_order_id', $data['razorpay_order_id'])->first();
        abort_unless($order, 404);

        $signature = hash_hmac('sha256', $order->razorpay_order_id.'|'.$paymentId, config('services.razorpay.demo_test_secret'));
        abort_unless(hash_equals($signature, $data['razorpay_signature']), 422, 'Razorpay payment verification failed.');

        if ($order->razorpay_payment_id !== null) {
            abort_unless($order->razorpay_payment_id === $paymentId, 409, 'This order was already completed.');
        } else {
            $payment = $this->send('GET', 'payments/'.$paymentId);
            abort_unless($this->matchesPayment($payment, $paymentId, $order), 422, 'The payment does not match this order.');
            if (($payment['status'] ?? null) === 'authorized') {
                $payment = $this->send('POST', 'payments/'.$paymentId.'/capture', [
                    'amount' => (int) $order->amount_paise,
                    'currency' => 'INR',
                ]);
            }
            abort_unless($this->matchesPayment($payment, $paymentId, $order) && ($payment['status'] ?? null) === 'captured',
                409, 'The payment is still awaiting confirmation.');

            DB::transaction(function () use ($demoVideo, $studentId, $order, $paymentId) {
                $orders = DB::table('demo_test_checkout_orders')->where('id', $order->id);
                $current = (clone $orders)->lockForUpdate()->first();
                abort_unless($current && ($current->razorpay_payment_id === null || $current->razorpay_payment_id === $paymentId), 409);
                if ($current->razorpay_payment_id === null) {
                    User::query()->lockForUpdate()->findOrFail($studentId);
                    $demoVideo->applyVerifiedSubscriptionPeriod($studentId, (int) $order->amount_paise,
                        $order->teacher_fee_paise === null ? null : (int) $order->teacher_fee_paise);
                    $orders->update(['razorpay_payment_id' => $paymentId, 'verified_at' => now()]);
                }
            }, attempts: 3);
        }

        $request->session()->flash('success', 'Your subscription is active.');

        return response()->json(['redirect' => route('student.demo-videos.checkout', $demoVideo)]);
    }

    private function matchesPayment(array $payment, string $paymentId, object $order): bool
    {
        return ($payment['id'] ?? null) === $paymentId
            && ($payment['order_id'] ?? null) === $order->razorpay_order_id
            && ($payment['amount'] ?? null) === (int) $order->amount_paise
            && ($payment['currency'] ?? null) === 'INR';
    }

    private function hasTestCredentials(): bool
    {
        $key = config('services.razorpay.demo_test_key');
        $secret = config('services.razorpay.demo_test_secret');

        return is_string($key) && str_starts_with($key, 'rzp_test_') && is_string($secret) && $secret !== '';
    }

    private function send(string $method, string $path, array $data = []): array
    {
        abort_unless($this->hasTestCredentials(), 503, 'Razorpay Checkout is currently unavailable.');

        try {
            $response = Http::withBasicAuth(config('services.razorpay.demo_test_key'), config('services.razorpay.demo_test_secret'))
                ->acceptJson()->connectTimeout(5)->timeout(15)
                ->send($method, 'https://api.razorpay.com/v1/'.$path, $data ? ['json' => $data] : []);
        } catch (ConnectionException) {
            abort(502, 'Razorpay is temporarily unreachable. Try again.');
        }

        $result = $response->json();
        abort_unless($response->successful() && is_array($result), 502, 'Razorpay was unable to complete the request. Try again.');

        return $result;
    }
}
