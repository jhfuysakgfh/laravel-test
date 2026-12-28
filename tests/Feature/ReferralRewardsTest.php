<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ReferralRewards;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReferralRewardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_homepage_explains_refer_and_earn(): void
    {
        $this->get('/')->assertOk()->assertSee('Refer &amp; earn', false)
            ->assertSee('referral rewards')->assertSee('₹500')->assertDontSee('100 points')->assertSee(route('student.register'));
    }

    public function test_first_confirmed_subscription_credits_exactly_100_points_once(): void
    {
        $referrer = User::factory()->create(['role' => 'student']);
        $student = User::factory()->create(['role' => 'student', 'referred_by' => $referrer->id]);
        DB::table('referral_rewards')->insert([
            'referrer_id' => $referrer->id, 'referred_student_id' => $student->id, 'points' => 100,
            'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);

        ReferralRewards::qualify($student->id, 100001);
        ReferralRewards::qualify($student->id, 100001);

        $this->assertDatabaseHas('referral_rewards', ['referred_student_id' => $student->id, 'status' => 'qualified', 'points' => 100]);
        $this->assertSame(100, (int) DB::table('referral_point_transactions')->where('user_id', $referrer->id)->sum('points'));
        $this->assertDatabaseCount('referral_point_transactions', 1);
    }

    public function test_subscription_amount_selects_the_highest_private_reward_tier(): void
    {
        foreach ([[30000, 0], [30001, 30], [50000, 30], [50001, 50], [100000, 50], [100001, 100]] as [$paise, $expected]) {
            $referrer = User::factory()->create(['role' => 'student']);
            $student = User::factory()->create(['role' => 'student', 'referred_by' => $referrer->id]);
            DB::table('referral_rewards')->insert([
                'referrer_id' => $referrer->id, 'referred_student_id' => $student->id, 'points' => 100,
                'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);

            ReferralRewards::qualify($student->id, $paise);
            $this->assertSame($expected, (int) DB::table('referral_point_transactions')->where('user_id', $referrer->id)->sum('points'));
        }
    }

    public function test_withdrawal_requires_5000_points_and_rejected_request_returns_points(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $page = route('student.referrals.index');
        $withdraw = route('student.referrals.withdraw');
        $this->actingAs($student)->get($page)->assertOk()->assertSee('5,000 points');
        $this->from($page)->post($withdraw, ['payout_details' => 'student@upi'])->assertSessionHasErrors('payout_details');

        DB::table('referral_point_transactions')->insert([
            'user_id' => $student->id, 'points' => 5000, 'kind' => 'referral_reward',
            'description' => 'Test balance', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->post($withdraw, ['payout_details' => 'student@upi'])->assertRedirect($page);
        $this->assertSame(0, (int) DB::table('referral_point_transactions')->where('user_id', $student->id)->sum('points'));
        $request = DB::table('referral_withdrawals')->sole();
        $this->assertSame(50000, (int) $request->amount_paise);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->patch(route('admin.referral-withdrawals.update', $request->id), [
            'status' => 'rejected', 'admin_note' => 'Please check payout details.',
        ])->assertRedirect();
        $this->assertSame(5000, (int) DB::table('referral_point_transactions')->where('user_id', $student->id)->sum('points'));
    }
}
