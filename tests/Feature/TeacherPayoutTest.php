<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TeacherPayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_bank_details_are_encrypted_masked_and_revealed_only_to_a_confirmed_admin(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $admin = User::factory()->create(['role' => 'admin']);
        $input = $this->bankDetails('001234567890');
        $save = route('teacher.payout-accounts.save');
        $adminIndex = route('admin.payouts.index');
        $reveal = route('admin.payout-accounts.details', $teacher);

        $this->actingAs($teacher)->from(route('teacher.payouts.index'))
            ->put($save, array_replace($input, ['current_password' => 'wrong']))
            ->assertSessionHasErrors('current_password');
        $this->assertNull(session()->getOldInput('account_number'));
        $this->assertNull(session()->getOldInput('account_number_confirmation'));
        $this->put($save, $input)->assertRedirectToRoute('teacher.payouts.index');

        $account = DB::table('teacher_payout_accounts')->first();
        $this->assertSame('7890', $account->last_four);
        $this->assertStringNotContainsString($input['account_number'], $account->bank_details);
        $this->assertSame($input['account_number'], json_decode(Crypt::decryptString($account->bank_details), true)['number']);
        $this->get(route('teacher.payouts.index'))->assertOk()->assertSee('7890')->assertDontSee($input['account_number']);
        $this->get($adminIndex)->assertForbidden();
        $this->post($reveal, ['version' => $account->version, 'current_password' => 'password'])->assertForbidden();

        $this->actingAs($admin)->get($adminIndex)->assertOk()->assertDontSee($input['account_number']);
        $this->post($reveal, ['version' => $account->version, 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->post($reveal, ['version' => $account->version, 'current_password' => 'password'])
            ->assertOk()->assertSee($input['account_number'])->assertHeader('Cache-Control', 'no-store, private');
        $this->assertDatabaseHas('teacher_payout_events', ['action' => 'account_viewed', 'actor_id' => $admin->id]);
        $this->patch(route('admin.payout-accounts.review', $teacher), ['version' => $account->version, 'status' => 'verified'])
            ->assertSessionHasErrors('verification_confirmed');
        $this->patch(route('admin.payout-accounts.review', $teacher), [
            'version' => $account->version, 'status' => 'needs_correction', 'review_note' => 'Confirm the IFSC.',
        ])->assertSessionHasNoErrors();
        $this->actingAs($teacher)->get(route('teacher.payouts.index'))->assertSee('Needs correction')->assertSee('Confirm the IFSC.');
    }

    public function test_monthly_payout_requires_reconciliation_and_a_current_verified_account(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $outsider = User::factory()->create(['role' => 'teacher']);
        $admin = User::factory()->create(['role' => 'admin']);
        $save = route('teacher.payout-accounts.save');
        $this->actingAs($teacher)->put($save, $this->bankDetails('001234567890'))->assertSessionHasNoErrors();
        $account = DB::table('teacher_payout_accounts')->first();
        $review = route('admin.payout-accounts.review', $teacher);
        $statement = [
            'teacher_id' => $teacher->id,
            'period' => now('Asia/Kolkata')->subMonthNoOverflow()->format('Y-m'),
            'reconciliation_reference' => 'recon-01',
            'gross' => '1000.00', 'commission' => '200.00', 'fees' => '23.60', 'deductions' => '20.00',
        ];
        $this->actingAs($admin)->post(route('admin.payouts.store'), $statement)->assertSessionHasErrors('live_reconciled');
        $statement['live_reconciled'] = '1';
        $this->post(route('admin.payouts.store'), $statement)->assertRedirectToRoute('admin.payouts.index');
        $this->post(route('admin.payouts.store'), $statement)->assertSessionHasErrors('period');

        $id = DB::table('teacher_payouts')->value('id');
        $payout = route('admin.payouts.update', $id);
        $this->get(route('admin.payouts.index', ['edit' => $id]))->assertOk()->assertSee('Edit draft statement');
        $this->put(route('admin.payouts.edit', $id), array_replace($statement, ['deductions' => '25.00']))
            ->assertRedirectToRoute('admin.payouts.index');
        $this->assertDatabaseHas('teacher_payouts', ['id' => $id, 'net_paise' => 75140, 'status' => 'draft']);
        $this->patch($payout, ['action' => 'approve'])->assertSessionHasErrors('action');
        $this->patch($review, ['version' => $account->version, 'status' => 'verified', 'verification_confirmed' => '1'])->assertSessionHasNoErrors();
        $this->patch($payout, ['action' => 'approve'])->assertSessionHasNoErrors();

        $this->actingAs($teacher)->put($save, $this->bankDetails('009876541234'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('teacher_payouts', ['id' => $id, 'status' => 'draft']);
        $current = DB::table('teacher_payout_accounts')->first();
        $this->actingAs($admin)->patch($review, ['version' => $account->version, 'status' => 'verified', 'verification_confirmed' => '1'])->assertConflict();
        $this->patch($review, ['version' => $current->version, 'status' => 'verified', 'verification_confirmed' => '1'])->assertSessionHasNoErrors();
        $this->patch($payout, ['action' => 'approve'])->assertSessionHasNoErrors();
        $this->patch($payout, ['action' => 'start'])->assertSessionHasNoErrors();
        $this->actingAs($teacher)->put($save, $this->bankDetails('001234567890'))->assertSessionHasErrors('account_number');

        $paid = ['action' => 'paid', 'transfer_reference' => 'bank-123', 'paid_on' => now('Asia/Kolkata')->toDateString()];
        $this->actingAs($admin)->patch($payout, $paid)->assertSessionHasErrors('bank_confirmed');
        $this->patch($payout, ['action' => 'failed', 'failure_note' => 'Bank confirmed rejection.', 'bank_confirmed' => '1'])->assertSessionHasNoErrors();
        $this->patch($payout, ['action' => 'approve'])->assertSessionHasNoErrors();
        $this->patch($payout, ['action' => 'start'])->assertSessionHasNoErrors();
        $this->patch($payout, $paid + ['bank_confirmed' => '1'])->assertSessionHasNoErrors();
        $this->patch($payout, ['action' => 'start'])->assertConflict();

        $this->actingAs($outsider)->get(route('teacher.payouts.index'))->assertOk()->assertDontSee('BANK-123');
        $this->actingAs($teacher)->get(route('teacher.payouts.index'))->assertOk()->assertSee('BANK-123')->assertSee('751.40');
        $this->assertDatabaseHas('teacher_payout_events', ['payout_id' => $id, 'action' => 'payout_paid', 'actor_id' => $admin->id]);
    }

    private function bankDetails(string $number): array
    {
        return [
            'account_holder' => 'Test Teacher',
            'account_number' => $number,
            'account_number_confirmation' => $number,
            'ifsc' => 'TEST0123456',
            'current_password' => 'password',
        ];
    }
}
