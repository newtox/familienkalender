<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventReminder extends Model
{
    public const OPTIONS = [0, 5, 10, 15, 30, 60, 120, 1440, 2880, 10080];

    protected $fillable = ['event_id', 'user_id', 'minutes'];

    protected function casts(): array
    {
        return ['minutes' => 'integer'];
    }
}
