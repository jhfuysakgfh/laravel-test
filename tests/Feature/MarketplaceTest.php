<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\User;
use App\Http\Controllers\RazorpayWebhookController;
use App\Services\BatchPayments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_marketplace_approval_checkout_and_expiring_access(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(8, 0));
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $other = User::factory()->create(['role' => 'student']);

        $this->actingAs($admin)->post(route('admin.marketplace.curriculum'), [
            'board' => 'UP Board', 'grade' => 10, 'subject' => 'Mathematics',
            'academic_session' => '2026-27', 'version' => 1,
            'source_url' => 'https://example.com/curriculum', 'syllabus' => 'Polynomials',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $curriculum = DB::table('curricula')->first();
        $this->get(route('admin.marketplace.index'))->assertOk()->assertSee('UP Board');

        $this->actingAs($teacher)->post(route('teacher.marketplace.course'), [
            'curriculum_id' => $curriculum->id, 'title' => 'Live mathematics',
            'description' => 'Class 10 mathematics', 'language' => 'Hindi',
            'coverage' => 'Full syllabus', 'monthly_fee' => '999.00',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $course = DB::table('marketplace_courses')->first();

        $this->post(route('teacher.marketplace.batch', $course->id), [
            'name' => 'Morning batch', 'starts_on' => '2026-12-01', 'ends_on' => '2027-03-31',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $batch = DB::table('course_batches')->first();
        $this->get(route('teacher.marketplace.index'))->assertOk()->assertSee('Morning batch');

        $this->actingAs($student)->get(route('student.marketplace.index'))->assertOk()->assertDontSee('Live mathematics');
        $this->post(route('student.marketplace.checkout', $batch->id))->assertNotFound();

        $this->actingAs($admin)->post(route('admin.marketplace.review-course', $course->id), [
            'status' => 'approved', 'commission_percent' => '20',
        ])->assertRedirect()->assertSessionHasNoErrors();

        Storage::fake('local');
        Storage::disk('local')->put('marketplace/notes.pdf', '%PDF-1.4');
        $resource = DB::table('course_resources')->insertGetId([
            'course_id' => $course->id, 'kind' => 'note', 'title' => 'Notes', 'topic' => 'Polynomials',
            'path' => 'marketplace/notes.pdf', 'status' => 'approved',
        ]);
        $session = DB::table('batch_sessions')->insertGetId([
            'batch_id' => $batch->id, 'topic' => 'Polynomials', 'meeting_url' => 'https://example.com/class',
            'starts_at' => now()->subMinute(), 'ends_at' => now()->addHour(),
        ]);

        $this->actingAs($student)->get(route('student.marketplace.index'))->assertOk()->assertSee('Live mathematics');
        $this->get(route('student.marketplace.resource', $resource))->assertNotFound();
        $this->get(route('student.marketplace.meeting', $session))->assertNotFound();
        $this->post(route('student.marketplace.checkout', $batch->id))->assertRedirect()->assertSessionHasNoErrors();

        $payment = Payment::firstOrFail();
        $this->assertSame('paid', $payment->status);
        $this->assertEquals(19980, $payment->commission_paise);
        $this->assertEquals(79920, $payment->teacher_paise);
        $expiry = DB::table('batch_subscriptions')->value('expires_at');
        BatchPayments::capture($payment, ['id' => $payment->razorpay_payment_id]);
        $this->assertSame($expiry, DB::table('batch_subscriptions')->value('expires_at'));

        $this->get(route('student.marketplace.meeting', $session))->assertRedirect('https://example.com/class');
        $this->get(route('student.marketplace.resource', $resource))->assertOk();
        $this->get(route('student.marketplace.index'))->assertOk()->assertSee('Morning batch');
        $this->get(route('student.marketplace.receipt', $payment->id))->assertOk()->assertSee('999.00');
        $this->post(route('student.marketplace.request-refund', $payment->id), ['reason' => 'Test refund'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.marketplace.review-refund', $payment->id), [
            'status' => 'eligible', 'review_note' => 'Eligible for review in the pilot.',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('marketplace_refund_requests', ['payment_id' => $payment->id, 'status' => 'eligible']);
        $this->get(route('admin.marketplace.index'))->assertOk()->assertSee('Captured test payments');
        $this->actingAs($teacher)->get(route('teacher.marketplace.index'))->assertOk()->assertSee('Captured test payments');

        $this->actingAs($other)->get(route('student.marketplace.resource', $resource))->assertNotFound();
        $this->get(route('student.marketplace.meeting', $session))->assertNotFound();
        $this->get(route('student.marketplace.receipt', $payment->id))->assertNotFound();
        $this->travel(32)->days();
        $this->actingAs($student)->get(route('student.marketplace.resource', $resource))->assertNotFound();
        $this->post(route('student.marketplace.checkout', $batch->id))->assertRedirect()->assertSessionHasNoErrors();
        $this->get(route('student.marketplace.resource', $resource))->assertOk();

        config(['services.razorpay.webhook_secret' => 'feature-test-secret']);
        Route::post('/marketplace-test-webhook', [RazorpayWebhookController::class, 'handle']);
        $order = new Payment;
        $order->forceFill([
            'user_id' => $other->id, 'batch_id' => $batch->id, 'razorpay_order_id' => 'order_example',
            'amount' => 999, 'status' => 'created', 'commission_bps' => 2000,
            'commission_paise' => 19980, 'teacher_paise' => 79920,
        ])->save();
        $payload = json_encode([
            'event' => 'payment.captured',
            'payload' => ['payment' => ['entity' => [
                'id' => 'pay_example', 'order_id' => 'order_example', 'status' => 'captured',
                'amount' => 99900, 'currency' => 'INR', 'method' => 'upi',
            ]]],
        ], JSON_THROW_ON_ERROR);
        $this->call('POST', '/marketplace-test-webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => 'invalid',
        ], $payload)->assertBadRequest();
        $this->assertSame('created', $order->fresh()->status);
        $signature = hash_hmac('sha256', $payload, 'feature-test-secret');
        $this->call('POST', '/marketplace-test-webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $signature,
        ], $payload)->assertOk();
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertTrue(BatchPayments::activeFor($other->id)->where('batch_id', $batch->id)->exists());
    }
}
