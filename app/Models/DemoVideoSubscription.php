<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DemoVideoSubscription extends Model
{
    protected $fillable = ['student_id', 'listed_price_paise', 'charged_paise', 'platform_share_paise', 'teacher_net_paise'];

    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where(fn (Builder $period) => $period->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function canRenew(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lte(now()->addWeek());
    }

    public function demoVideo(): BelongsTo
    {
        return $this->belongsTo(DemoVideo::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
