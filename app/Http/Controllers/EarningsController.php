<?php

namespace App\Http\Controllers;

use App\Models\DemoVideo;
use App\Models\DemoVideoSubscription;
use App\Models\Payment;
use App\Services\MarketplaceEarnings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EarningsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $input = $request->validate(['amount' => 'nullable|numeric|decimal:0,2|between:0,100000']);
        $previewAmount = $input['amount'] ?? '500.00';
        $teacherFee = (int) round($previewAmount * 100);
        $platformFee = MarketplaceEarnings::platformFeePerSide($teacherFee);
        $gross = $teacherFee + $platformFee;
        $settings = MarketplaceEarnings::settings();
        $preview = MarketplaceEarnings::estimateFees($gross, $settings);
        $preview['gross'] = $gross;
        $preview['platform'] = $platformFee;
        $preview['teacher'] = $teacherFee - $platformFee;
        $preview['net'] = $preview['teacher'] - $preview['gateway_fee_paise'] - $preview['gateway_gst_paise'] - $preview['other_fee_paise'];

        $availableDemos = DemoVideo::approved()
            ->when($user->role === 'teacher', fn ($demos) => $demos->where('user_id', $user->id))
            ->withAvailableMedia()->select('demo_videos.id');
        $demoTotals = DemoVideoSubscription::active()->whereNotNull('listed_price_paise')
            ->whereIn('demo_video_id', $availableDemos)
            ->selectRaw('COALESCE(SUM(platform_share_paise), 0) AS platform,
                COALESCE(SUM(teacher_net_paise), 0) AS teacher_net')
            ->first();

        $query = Payment::forMarketplace()->where('payments.status', 'paid')
            ->when($user->role === 'teacher', fn ($payments) => $payments->where('marketplace_courses.teacher_id', $user->id));
        $totals = (clone $query)->select([])->selectRaw(
            'COALESCE(SUM(payments.amount), 0) AS gross,
            COALESCE(SUM(payments.commission_paise), 0) AS platform,
            COALESCE(SUM(payments.teacher_paise), 0) AS teacher,
            COALESCE(SUM(payments.gateway_fee_paise), 0) AS gateway,
            COALESCE(SUM(payments.gateway_gst_paise), 0) AS gst,
            COALESCE(SUM(payments.other_fee_paise), 0) AS other'
        )->first();
        $payments = $query->join('users as earning_teachers', 'earning_teachers.id', '=', 'marketplace_courses.teacher_id')
            ->addSelect('earning_teachers.name as teacher_name')->latest('payments.id')->simplePaginate(15)->withQueryString();

        return view('earnings.index', compact('user', 'settings', 'previewAmount', 'preview', 'demoTotals', 'totals', 'payments'));
    }

    public function updateFees(Request $request)
    {
        $fees = $request->validate([
            'gateway_percent' => 'required|numeric|decimal:0,2|between:0,100',
            'gst_percent' => 'required|numeric|decimal:0,2|between:0,100',
            'other_fee' => 'required|numeric|decimal:0,2|between:0,100000',
        ]);
        DB::table('marketplace_earning_settings')->where('id', 1)->update([
            'gateway_fee_bps' => (int) round($fees['gateway_percent'] * 100),
            'gateway_gst_bps' => (int) round($fees['gst_percent'] * 100),
            'other_fee_paise' => (int) round($fees['other_fee'] * 100),
        ]);

        return redirect()->route('admin.earnings.index')->with('success', 'Fee estimates saved for future payments.');
    }
}
