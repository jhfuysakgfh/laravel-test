<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReferralWithdrawalController extends Controller
{
    public function index()
    {
        $withdrawals = DB::table('referral_withdrawals')
            ->leftJoin('users', 'users.id', '=', 'referral_withdrawals.user_id')
            ->leftJoin('public_referrers', 'public_referrers.id', '=', 'referral_withdrawals.public_referrer_id')
            ->select('referral_withdrawals.*', DB::raw('COALESCE(users.name, public_referrers.name) as name'),
                DB::raw('COALESCE(users.email, public_referrers.email) as email'))
            ->latest('referral_withdrawals.id')->paginate(30);
        return view('admin.referral-withdrawals', compact('withdrawals'));
    }

    public function update(Request $request, int $withdrawal)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['paid', 'rejected'])], 'admin_note' => ['nullable', 'string', 'max:1000']]);
        DB::transaction(function () use ($withdrawal, $data) {
            $item = DB::table('referral_withdrawals')->where('id', $withdrawal)->lockForUpdate()->first();
            abort_unless($item, 404);
            abort_unless($item->status === 'pending', 409, 'This withdrawal has already been processed.');
            DB::table('referral_withdrawals')->where('id', $withdrawal)->update([
                'status' => $data['status'], 'admin_note' => $data['admin_note'] ?? null,
                'processed_at' => now(), 'updated_at' => now(),
            ]);
            if ($data['status'] === 'rejected') {
                DB::table('referral_point_transactions')->insert([
                    'user_id' => $item->user_id, 'public_referrer_id' => $item->public_referrer_id,
                    'points' => $item->points, 'kind' => 'withdrawal_refund',
                    'description' => 'Points returned from rejected withdrawal request', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }, attempts: 3);
        return back()->with('success', 'Withdrawal request updated.');
    }
}
