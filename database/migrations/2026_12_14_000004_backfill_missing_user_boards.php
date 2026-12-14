<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            foreach (['student', 'teacher'] as $role) {
                $missing = DB::table('users')->where('role', $role)
                    ->where(fn ($query) => $query->whereNull('board')->orWhereRaw("TRIM(board) = ''"));
                $updated = $missing->update(['board' => 'UP Board']);
                $remaining = $missing->count();
                if ($remaining > 0) {
                    throw new RuntimeException("Missing boards remain for role $role");
                }
                if (app()->runningInConsole() && ! app()->runningUnitTests()) {
                    echo "UP Board backfill ($role): $updated updated, $remaining missing\n";
                }
            }
        });
    }

    public function down(): void
    {
        // Backfilled values cannot be distinguished from a user's own selection.
    }
};
