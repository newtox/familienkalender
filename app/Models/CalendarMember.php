<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class CalendarMember extends Pivot
{
    public const OWNER = 'owner';
    public const EDITOR = 'editor';
    public const VIEWER = 'viewer';

    public const ROLES = [self::OWNER, self::EDITOR, self::VIEWER];

    protected $table = 'calendar_user';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'visible' => 'boolean',
        ];
    }
}
