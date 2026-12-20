<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LiveClassActivity extends Model
{
    protected $fillable = ['live_class_id', 'type', 'prompt', 'options', 'correct_option'];

    protected function casts(): array
    {
        return ['options' => 'array', 'correct_option' => 'integer'];
    }

    public function liveClass(): BelongsTo { return $this->belongsTo(LiveClass::class); }
    public function answers(): HasMany { return $this->hasMany(LiveClassActivityAnswer::class); }
}
