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
            'status' => 'approved', 'commission_percent' => '90',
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
        $this->assertEquals(2000, $payment->commission_bps);
        $this->assertEquals(19980, $payment->commission_paise);
        $this->assertEquals(89910, $payment->teacher_paise);
        $this->assertEquals(2198, $payment->gateway_fee_paise);
        $this->assertEquals(396, $payment->gateway_gst_paise);
        $this->assertSame(87316, $payment->teacherNetPaise());
        $this->assertSame('estimate', $payment->gateway_fee_source);
        $expiry = DB::table('batch_subscriptions')->value('expires_at');
        $renewalLink = route('student.marketplace.index', ['course_id' => $course->id]).'#batch-'.$batch->id;
        $this->get(route('student.dashboard'))->assertOk()->assertDontSee($renewalLink);
        $this->get($renewalLink)->assertOk()->assertDontSee('Renew and pay');
        $this->post(route('student.marketplace.checkout', $batch->id))->assertConflict();
        $this->travelTo(\Illuminate\Support\Carbon::parse($expiry)->subWeek());
        $this->get(route('student.dashboard'))->assertOk()->assertSee($renewalLink)->assertSee('Renew and pay');
        $this->get($renewalLink)->assertOk()->assertSee('Renew and pay')->assertSee('10 Feb 2027');
        $this->artisan('subscriptions:remind-expiry')->assertSuccessful();
        $this->artisan('subscriptions:remind-expiry')->assertSuccessful();
        $this->assertSame(1, DB::table('portal_notifications')->where('user_id', $student->id)
            ->where('title', 'Your subscription ends soon')->count());
        $this->travelBack();
        $this->travelTo(\Illuminate\Support\Carbon::parse($payment->created_at));
        BatchPayments::capture($payment, ['id' => $payment->razorpay_payment_id]);
        $this->assertSame($expiry, DB::table('batch_subscriptions')->value('expires_at'));

        $this->get(route('student.marketplace.meeting', $session))->assertRedirect('https://example.com/class');
        $this->get(route('student.marketplace.resource', $resource))->assertOk();
        $this->get(route('student.marketplace.index'))->assertOk()->assertSee('Morning batch');
        $this->get(route('student.marketplace.receipt', $payment->id))->assertOk()->assertSee('1,098.90');
        $this->post(route('student.marketplace.request-refund', $payment->id), ['reason' => 'Test refund'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.marketplace.review-refund', $payment->id), [
            'status' => 'eligible', 'review_note' => 'Eligible for review in the pilot.',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('marketplace_refund_requests', ['payment_id' => $payment->id, 'status' => 'eligible']);
        $this->get(route('admin.marketplace.index'))->assertOk()->assertSee('Captured test payments');
        $this->get(route('admin.earnings.index'))->assertOk()
            ->assertSee('Save fee estimates')->assertSee('₹873.16')->assertSee('₹437.02');
        $settings = ['gateway_percent' => '2.50', 'gst_percent' => '18', 'other_fee' => '5.00'];
        $this->patch(route('admin.earnings.fees'), $settings)->assertRedirect(route('admin.earnings.index'));
        $this->assertEquals(0, $payment->fresh()->other_fee_paise);
        $this->actingAs($teacher)->get(route('teacher.marketplace.index'))->assertOk()->assertSee('Teacher platform fee (10%)')
            ->assertSee('₹899.10')->assertDontSee('₹1,098.90')->assertDontSee('Student pays');
        $this->get(route('teacher.earnings.index'))->assertOk()
            ->assertSee('Live mathematics')->assertSee('₹873.16')->assertSee('₹428.77')
            ->assertDontSee('Save fee estimates');
        $this->get(route('teacher.earnings.index', ['amount' => 0]))->assertOk()->assertDontSee('Total charged to students');
        $this->get(route('teacher.earnings.index', ['amount' => '1000.00']))->assertOk()
            ->assertSee('₹100.00')->assertSee('₹900.00')->assertDontSee('₹200.00')->assertDontSee('₹1,100.00')
            ->assertDontSee('₹1,098.90')->assertDontSee('Student pays');
        $this->actingAs($admin)->get(route('admin.earnings.index', ['amount' => '1000.00']))->assertOk()
            ->assertSee('₹200.00')->assertSee('₹1,100.00');
        $this->actingAs($teacher);
        $this->patch(route('admin.earnings.fees'), $settings)->assertForbidden();
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $this->actingAs($otherTeacher)->get(route('teacher.earnings.index'))->assertOk()->assertDontSee('Live mathematics');

        $this->actingAs($other)->get(route('student.marketplace.resource', $resource))->assertNotFound();
        $this->get(route('teacher.earnings.index'))->assertForbidden();
        $this->get(route('student.marketplace.meeting', $session))->assertNotFound();
        $this->get(route('student.marketplace.receipt', $payment->id))->assertNotFound();
        $this->travel(32)->days();
        $this->actingAs($student)->get(route('student.marketplace.resource', $resource))->assertNotFound();
        $this->post(route('student.marketplace.checkout', $batch->id))->assertRedirect()->assertSessionHasNoErrors();
        $renewal = Payment::latest('id')->firstOrFail();
        $this->assertEquals(2747, $renewal->gateway_fee_paise);
        $this->assertEquals(494, $renewal->gateway_gst_paise);
        $this->assertEquals(500, $renewal->other_fee_paise);
        $this->assertSame(86169, $renewal->teacherNetPaise());
        $this->get(route('student.marketplace.resource', $resource))->assertOk();

        config(['services.razorpay.webhook_secret' => 'feature-test-secret']);
        Route::post('/marketplace-test-webhook', [RazorpayWebhookController::class, 'handle']);
        $order = new Payment;
        $order->forceFill([
            'user_id' => $other->id, 'batch_id' => $batch->id, 'razorpay_order_id' => 'order_example',
            'amount' => 999, 'status' => 'created', 'commission_bps' => 2000,
            'commission_paise' => 19980, 'teacher_paise' => 79920, 'other_fee_paise' => 500,
        ])->save();
        $payload = json_encode([
            'event' => 'payment.captured',
            'payload' => ['payment' => ['entity' => [
                'id' => 'pay_example', 'order_id' => 'order_example', 'status' => 'captured',
                'amount' => 99900, 'currency' => 'INR', 'method' => 'upi', 'fee' => 2360, 'tax' => 360,
            ]]],
        ], JSON_THROW_ON_ERROR);
        $this->call('POST', '/marketplace-test-webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => 'invalid',
        ], $payload)->assertBadRequest();
        $this->assertSame('created', $order->fresh()->status);
        $teacher->forceFill(['class_start_date' => '2027-01-31'])->save();
        $signature = hash_hmac('sha256', $payload, 'feature-test-secret');
        $this->call('POST', '/marketplace-test-webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $signature,
        ], $payload)->assertOk();
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertEquals(2000, $order->fresh()->gateway_fee_paise);
        $this->assertEquals(360, $order->fresh()->gateway_gst_paise);
        $this->assertSame('razorpay', $order->fresh()->gateway_fee_source);
        $this->assertSame(77060, $order->fresh()->teacherNetPaise());
        $prepaid = DB::table('batch_subscriptions')->where('student_id', $other->id)->sole();
        $this->assertSame('2027-01-30 18:30:00', $prepaid->starts_at);
        $this->assertSame('2027-02-27 18:30:00', $prepaid->expires_at);
        $this->assertFalse(BatchPayments::activeFor($other->id)->exists());
        $this->travelTo(\Illuminate\Support\Carbon::parse($prepaid->starts_at));
        $this->assertTrue(BatchPayments::activeFor($other->id)->where('batch_id', $batch->id)->exists());

        $this->travelTo(\Illuminate\Support\Carbon::parse($prepaid->expires_at)->subWeek());
        $this->actingAs($other)->post(route('student.marketplace.checkout', $batch->id))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('2027-03-27 18:30:00', BatchPayments::activeFor($other->id)->value('expires_at'));
        $this->post(route('student.marketplace.checkout', $batch->id))->assertConflict();
    }
}
