<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ReferralRewards;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use App\Models\AcademicClass;
use Tests\TestCase;

class PublicReferralDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function referralEmailCode(string $email, ?string $intent = null): string
    {
        Notification::fake();
        $payload = ['email' => $email];
        if ($intent) $payload['intent'] = $intent;
        $this->postJson(route('refer-earn.code'), $payload)->assertOk();
        $code = null;
        Notification::assertSentOnDemand(\App\Notifications\SignupCode::class,
            function ($notification, $channels, $recipient) use ($email, &$code) {
                $code = $notification->code;
                return $recipient->routes['mail'] === $email && $channels === ['mail'];
            });
        return $code;
    }

    public function test_new_verified_email_can_create_and_reopen_a_password_protected_referral_dashboard(): void
    {
        $email = 'new-referrer@example.test';
        $code = $this->referralEmailCode($email);
        $this->post(route('refer-earn.claim'), ['email' => $email, 'email_code' => $code])
            ->assertRedirect(route('refer-earn'))->assertSessionHas('verified_referral_email', $email);

        $this->post(route('refer-earn.profile'), [
            'name' => 'Public Referrer', 'password' => 'Referral@123', 'password_confirmation' => 'Referral@123',
        ])->assertRedirect(route('refer-earn'));

        $referrer = DB::table('public_referrers')->where('email', $email)->sole();
        $this->assertTrue(Hash::check('Referral@123', $referrer->password));
        $this->assertDatabaseCount('users', 0);
        $this->get(route('refer-earn'))->assertOk()->assertSee($referrer->referral_code)->assertSee('Share invite');

        $this->post(route('refer-earn.logout'))->assertRedirect(route('refer-earn'));
        $this->post(route('refer-earn.login'), ['email' => $email, 'password' => 'Referral@123'])
            ->assertRedirect(route('refer-earn'));
        $this->get(route('refer-earn'))->assertOk()->assertSee('Available points');

        $this->post(route('refer-earn.logout'));
        $this->travel(61)->seconds();
        $resetCode = $this->referralEmailCode($email, 'reset');
        $this->post(route('refer-earn.claim'), ['email' => $email, 'email_code' => $resetCode])
            ->assertRedirect(route('refer-earn'))->assertSessionHas('password_reset_email', $email);
        $this->post(route('refer-earn.password'), [
            'password' => 'Changed@123', 'password_confirmation' => 'Changed@123',
        ])->assertRedirect(route('refer-earn'));
        $this->assertTrue(Hash::check('Changed@123', DB::table('public_referrers')->where('email', $email)->value('password')));
    }

    public function test_verified_existing_teacher_uses_teacher_dashboard_and_keeps_legacy_public_referral_balance(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher', 'name' => 'Teacher Referrer']);
        $profileId = DB::table('public_referrers')->insertGetId([
            'name' => 'Teacher Referrer', 'email' => $teacher->email, 'referral_code' => 'OLDTEACHER1',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('referral_point_transactions')->insert([
            'public_referrer_id' => $profileId, 'points' => 5000, 'kind' => 'referral_reward',
            'description' => 'Legacy public referral reward', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $code = $this->referralEmailCode($teacher->email);

        $this->post(route('refer-earn.claim'), ['email' => $teacher->email, 'email_code' => $code])
            ->assertRedirect(route('teacher.login'));
        $this->assertDatabaseHas('public_referrers', ['id' => $profileId, 'linked_user_id' => $teacher->id]);
        $this->actingAs($teacher)->get(route('teacher.referrals.index'))->assertOk()
            ->assertSee('5,000 points')->assertSee('500.00')->assertSee('Request');
        $this->actingAs($teacher)->post(route('teacher.referrals.withdraw'), ['payout_details' => 'teacher@upi'])
            ->assertRedirect(route('teacher.referrals.index'));
        $this->assertDatabaseHas('referral_withdrawals', ['user_id' => $teacher->id, 'points' => 5000, 'amount_paise' => 50000]);
    }

    public function test_teacher_can_be_credited_by_a_student_signup_and_see_the_referral(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher', 'referral_code' => 'TEACHREF01']);
        $student = User::factory()->create(['role' => 'student', 'referred_by' => $teacher->id]);
        DB::table('referral_rewards')->insert([
            'referrer_id' => $teacher->id, 'referred_student_id' => $student->id, 'points' => 100,
            'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);

        ReferralRewards::qualify($student->id, 100001);

        $this->actingAs($teacher)->get(route('teacher.referrals.index'))->assertOk()
            ->assertSee($student->name)->assertSee('100 points')->assertSee('Share invite');
        $this->assertSame(100, (int) DB::table('referral_point_transactions')->where('user_id', $teacher->id)->sum('points'));
    }

    public function test_student_signup_through_a_teacher_or_public_link_records_the_verified_referrer(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher', 'referral_code' => 'TEACHCODE22']);
        $this->get(route('register', ['role' => 'student', 'ref' => $teacher->referral_code]))->assertOk();
        $class = AcademicClass::create(['name' => 'Class 6', 'grade_number' => 6, 'is_active' => true]);
        $teacherReferralEmail = 'teacher-invitee@example.test';
        $this->post(route('student.register.submit'), [
            'name' => 'Teacher Referred', 'email' => $teacherReferralEmail,
            'email_code' => $this->signupCode($teacherReferralEmail), 'password' => 'Student@123',
            'password_confirmation' => 'Student@123', 'board' => 'UP Board', 'preferred_class_id' => $class->id,
        ])->assertRedirect(route('student.dashboard'));
        $teacherReferredStudent = User::where('email', $teacherReferralEmail)->sole();
        $this->assertSame($teacher->id, (int) $teacherReferredStudent->referred_by);

        $profileId = DB::table('public_referrers')->insertGetId([
            'name' => 'Public Link Owner', 'email' => 'public-link@example.test', 'referral_code' => 'PUBCODE0022',
            'password' => Hash::make('Referral@123'), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->post(route('student.logout'));
        $this->get(route('register', ['role' => 'student', 'ref' => 'PUBCODE0022']))->assertOk();
        $publicReferralEmail = 'public-referred@example.test';
        $this->post(route('student.register.submit'), [
            'name' => 'Public Referred', 'email' => $publicReferralEmail,
            'email_code' => $this->signupCode($publicReferralEmail), 'password' => 'Student@123',
            'password_confirmation' => 'Student@123', 'board' => 'UP Board', 'preferred_class_id' => $class->id,
        ])->assertRedirect(route('student.dashboard'));
        $publicReferredStudent = User::where('email', $publicReferralEmail)->sole();
        $this->assertSame($profileId, (int) $publicReferredStudent->referred_by_public_referrer_id);
        $this->assertDatabaseHas('referral_rewards', [
            'public_referrer_id' => $profileId, 'referred_student_id' => $publicReferredStudent->id,
        ]);
    }

    public function test_public_referrer_withdrawal_is_blocked_below_500_rupees_and_admin_rejection_returns_points(): void
    {
        $profileId = DB::table('public_referrers')->insertGetId([
            'name' => 'Public Referrer', 'email' => 'payout@example.test', 'referral_code' => 'PUBLICREF01',
            'password' => Hash::make('Referral@123'), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('referral_point_transactions')->insert([
            'public_referrer_id' => $profileId, 'points' => 4999, 'kind' => 'referral_reward',
            'description' => 'Available points', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->withSession(['public_referrer_id' => $profileId])->from(route('refer-earn'))
            ->post(route('refer-earn.withdraw'), ['payout_details' => 'public@upi'])->assertSessionHasErrors('payout_details');

        DB::table('referral_point_transactions')->insert([
            'public_referrer_id' => $profileId, 'points' => 1, 'kind' => 'referral_reward',
            'description' => 'Final point', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->post(route('refer-earn.withdraw'), ['payout_details' => 'public@upi'])->assertRedirect(route('refer-earn'));
        $withdrawal = DB::table('referral_withdrawals')->where('public_referrer_id', $profileId)->sole();
        $this->assertSame(50000, (int) $withdrawal->amount_paise);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->patch(route('admin.referral-withdrawals.update', $withdrawal->id), [
            'status' => 'rejected', 'admin_note' => 'Please verify payout details.',
        ])->assertRedirect();
        $this->assertSame(5000, (int) DB::table('referral_point_transactions')->where('public_referrer_id', $profileId)->sum('points'));
    }
}
