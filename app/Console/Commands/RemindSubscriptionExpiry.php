<?php

namespace App\Console\Commands;

use App\Models\PortalNotification;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RemindSubscriptionExpiry extends Command
{
    protected $signature = 'subscriptions:remind-expiry';
    protected $description = 'Notify students once during the final week of each subscription';

    public function handle(): int
    {
        $sources = [
            'demo_video_subscriptions' => DB::table('demo_video_subscriptions as s')
                ->join('demo_videos as c', 'c.id', '=', 's.demo_video_id')
                ->join('users as t', 't.id', '=', 'c.user_id'),
            'batch_subscriptions' => DB::table('batch_subscriptions as s')
                ->join('course_batches as b', 'b.id', '=', 's.batch_id')
                ->join('marketplace_courses as c', 'c.id', '=', 'b.course_id')
                ->join('users as t', 't.id', '=', 'c.teacher_id'),
        ];

        foreach ($sources as $table => $source) {
            $due = $source->select('s.id', 's.student_id', 's.expires_at', 'c.title', 't.name')
                ->where('s.expires_at', '>', now())->where('s.expires_at', '<=', now()->addWeek())
                ->where(fn ($q) => $q->whereNull('s.reminded_for_expiry')
                    ->orWhereColumn('s.reminded_for_expiry', '<>', 's.expires_at'));

            foreach ($due->lazyById(200, 's.id', 'id') as $row) {
                DB::transaction(function () use ($table, $row) {
                    // Claim this exact expiry so retries, renewals and inbox deletion are safe.
                    $claimed = DB::table($table)->where('id', $row->id)
                        ->where('expires_at', $row->expires_at)->where('expires_at', '>', now())
                        ->where(fn ($q) => $q->whereNull('reminded_for_expiry')
                            ->orWhere('reminded_for_expiry', '<>', $row->expires_at))
                        ->update(['reminded_for_expiry' => $row->expires_at]);

                    if ($claimed) {
                        $end = Carbon::parse($row->expires_at)->timezone('Asia/Kolkata')->format('j F Y, g:i A');
                        PortalNotification::deliver(
                            User::whereKey($row->student_id)->where('role', 'student'),
                            'Your subscription ends soon',
                            "Your subscription to {$row->title} with {$row->name} ends on {$end} IST. Check your dashboard for renewal options.",
                            'student.dashboard'
                        );
                    }
                }, 3);
            }
        }

        return self::SUCCESS;
    }
}
