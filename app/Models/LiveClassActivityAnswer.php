<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveClassActivityAnswer extends Model
{
    protected $fillable = ['live_class_activity_id', 'student_id', 'selected_option'];
    public function activity(): BelongsTo { return $this->belongsTo(LiveClassActivity::class, 'live_class_activity_id'); }
}
