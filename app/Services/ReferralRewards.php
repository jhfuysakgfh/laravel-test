<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReferralRewards
{
    public static function qualify(int $studentId): void
    {
        DB::transaction(function () use ($studentId) {
            $student = User::query()->lockForUpdate()->find($studentId);
            if (!$student || !$student->referred_by || $student->role !== 'student') {
                return;
            }

            $reward = DB::table('referral_rewards')->where('referred_student_id', $studentId)->lockForUpdate()->first();
            if (!$reward || $reward->status === 'qualified') {
                return;
            }

            User::query()->lockForUpdate()->findOrFail($reward->referrer_id);

            DB::table('referral_rewards')->where('id', $reward->id)->update([
                'status' => 'qualified', 'qualified_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('referral_point_transactions')->insert([
                'user_id' => $reward->referrer_id,
                'referral_reward_id' => $reward->id,
                'points' => 100,
                'kind' => 'referral_reward',
                'description' => 'Student subscription referral reward',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }, attempts: 3);
    }
}
