<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $queue = config('queue.connections.'.config('queue.default'));
        if (($queue['driver'] ?? null) !== 'database' || !Schema::connection($queue['connection'])->hasTable($queue['table'])) {
            return;
        }

        $availableAt = now()->timestamp;
        DB::connection($queue['connection'])->table($queue['table'])
            ->where('queue', 'demo-video-reviews')
            ->whereNull('reserved_at')
            ->where('available_at', '>', $availableAt)
            ->update(['available_at' => $availableAt]);
    }

    public function down(): void
    {
        // A review may have run since it was released.
    }
};
