<?php

namespace Tests\Feature;

use App\Http\Controllers\RazorpayWebhookController;
use App\Models\DemoVideo;
use App\Models\PortalNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LiveCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_prepaid_month_and_reminder_follow_the_teachers_start_in_india(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 15)->startOfDay());
        $student = User::factory()->create(['role' => 'student']);
        $teacher = User::factory()->create(['role' => 'teacher', 'class_start_date' => '2026-12-29']);
        $video = DemoVideo::create(['user_id' => $teacher->id, 'title' => 'Math', 'file_path' => 'math.mp4']);
        $video->applyVerifiedSubscriptionPeriod($student->id, 11000, 10000);
        $expiry = $video->subscriptions()->sole()->expires_at;
        $this->assertSame('2027-01-29 00:00', $expiry->timezone('Asia/Kolkata')->format('Y-m-d H:i'));

        $this->travelTo($expiry->subWeek()->subSecond());
        $this->artisan('subscriptions:remind-expiry')->assertSuccessful();
        $this->assertDatabaseCount('portal_notifications', 0);
        $this->travelTo($expiry->subWeek());
        $this->artisan('subscriptions:remind-expiry')->assertSuccessful();
        $notice = PortalNotification::sole();
        $this->assertEquals($student->id, $notice->user_id);
        $this->assertStringContainsString('29 January 2027', $notice->body);
        $notice->delete();
        $this->artisan('subscriptions:remind-expiry')->assertSuccessful();
        $this->assertDatabaseCount('portal_notifications', 0);

        $video->applyVerifiedSubscriptionPeriod($student->id, 11000, 10000);
        $renewed = $video->subscriptions()->sole()->expires_at;
        $this->assertSame('2027-02-28 00:00', $renewed->timezone('Asia/Kolkata')->format('Y-m-d H:i'));
        $this->travelTo($renewed->subWeek());
        $this->artisan('subscriptions:remind-expiry')->assertSuccessful();
        $this->assertStringContainsString('28 February 2027', PortalNotification::sole()->body);
    }

    public function test_live_mode_requires_live_keys_and_only_processes_a_signed_capture_once(): void
    {
        Http::preventStrayRequests();
        $student = User::factory()->create(['role' => 'student']);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $video = DemoVideo::create([
            'user_id' => $teacher->id, 'title' => 'Math', 'file_path' => 'demo-videos/math.mp4', 'monthly_teaching_fee' => '100.00',
        ]);
        $video->forceFill(['review_status' => DemoVideo::APPROVED])->save();
        Storage::fake('local')->put($video->file_path, 'fixture');
        config([
            'services.razorpay.enabled' => true, 'services.razorpay.live' => true,
            'services.razorpay.key' => 'rzp_test_fixture', 'services.razorpay.secret' => 'api-fixture',
            'services.razorpay.webhook_secret' => 'hook-fixture',
        ]);
        Route::post('/test-capture', [RazorpayWebhookController::class, 'handle']);
        $url = route('student.demo-videos.test-order', $video);
        $this->actingAs($student)->postJson($url)->assertServiceUnavailable();
        config(['services.razorpay.key' => 'rzp_live_fixture']);
        $this->get(route('student.demo-videos.checkout', $video))->assertSee('Live payment')->assertDontSee('No money will be charged');
        Http::fake(['api.razorpay.com/v1/orders' => Http::response(['id' => 'order_Live', 'amount' => 11000, 'currency' => 'INR'])]);
        $this->postJson($url, ['amount' => 1])->assertCreated()->assertJsonPath('amount', 11000)
            ->assertJsonPath('key', 'rzp_live_fixture')->assertDontSee('api-fixture');
        $this->assertDatabaseHas('demo_test_checkout_orders', ['razorpay_order_id' => 'order_Live', 'is_live' => true]);
        $send = function ($amount, $secret = 'hook-fixture') {
            $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => [
                'id' => 'pay_Live', 'order_id' => 'order_Live', 'status' => 'captured', 'currency' => 'INR', 'amount' => $amount,
            ]]]]);
            return $this->call('POST', '/test-capture', [], [], [], [
                'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, $secret),
            ], $body);
        };
        $send(11000, 'wrong')->assertBadRequest();
        $send(1)->assertBadRequest();
        $this->assertDatabaseCount('demo_video_subscriptions', 0);
        $send(11000)->assertOk();
        $expiry = $video->subscriptions()->sole()->expires_at;
        $send(11000)->assertOk();
        $this->postJson(route('student.demo-videos.test-verify', $video), [
            'razorpay_order_id' => 'order_Live', 'razorpay_payment_id' => 'pay_Live',
            'razorpay_signature' => hash_hmac('sha256', 'order_Live|pay_Live', 'api-fixture'),
        ])->assertOk();
        $this->assertTrue($video->subscriptions()->sole()->expires_at->equalTo($expiry));
    }
}
