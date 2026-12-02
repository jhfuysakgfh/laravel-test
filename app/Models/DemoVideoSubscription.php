<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DemoVideoSubscription extends Model
{
    protected $fillable = ['student_id'];

    public function demoVideo(): BelongsTo
    {
        return $this->belongsTo(DemoVideo::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
