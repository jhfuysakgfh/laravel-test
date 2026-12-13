<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PortalNotification extends Model
{
    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id)->where('role', $user->role);
    }

    public static function deliver(Builder $users, string $title, string $body, ?string $route = null): int
    {
        $now = now();
        $count = 0;
        $users->select('id', 'role')->chunkById(300, function ($batch) use ($title, $body, $route, $now, &$count) {
            self::insert($batch->map(fn ($user) => [
                'user_id' => $user->id,
                'role' => $user->role,
                'title' => $title,
                'body' => $body,
                'route_name' => $route,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all());
            $count += $batch->count();
        });

        return $count;
    }
}
