<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassChatMessage extends Model
{
    protected $fillable = ['author_id', 'body', 'image_path', 'document_path', 'document_name'];

    public function classChat(): BelongsTo
    {
        return $this->belongsTo(ClassChat::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
