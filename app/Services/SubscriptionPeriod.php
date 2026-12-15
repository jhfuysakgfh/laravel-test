<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class SubscriptionPeriod
{
    public static function start(?string $teachingDay, ?string $batchDay = null): CarbonImmutable
    {
        $start = now()->toImmutable();
        foreach ([$teachingDay, $batchDay] as $day) {
            if ($day) {
                $start = $start->max(CarbonImmutable::parse($day, 'Asia/Kolkata')->startOfDay());
            }
        }

        return $start->setTimezone(config('app.timezone'));
    }

    public static function end(CarbonInterface $start): CarbonImmutable
    {
        // Apply calendar arithmetic before converting local midnight back to storage time.
        return $start->toImmutable()->setTimezone('Asia/Kolkata')
            ->addMonthNoOverflow()->setTimezone(config('app.timezone'));
    }
}
