<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoogleCalendarConnection extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = ['google_subject', 'refresh_token'];

    protected $hidden = ['refresh_token', 'google_subject'];

    protected function casts(): array
    {
        return ['refresh_token' => 'encrypted'];
    }
}
