<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DemoVideoSubscription extends Model
{
    protected $fillable = ['student_id', 'listed_price_paise', 'charged_paise', 'platform_share_paise', 'teacher_net_paise'];

    public function demoVideo(): BelongsTo
    {
        return $this->belongsTo(DemoVideo::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
