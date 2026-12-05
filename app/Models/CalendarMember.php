<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class CalendarMember extends Pivot
{
    public const OWNER = 'owner';
    public const EDITOR = 'editor';
    public const VIEWER = 'viewer';

    public const ROLES = [self::OWNER, self::EDITOR, self::VIEWER];

    public const PIVOT_COLUMNS = ['role', 'status', 'color', 'visible', 'invited_by', 'remind_minutes', 'notify_created', 'notify_updated', 'notify_deleted'];

    protected $table = 'calendar_user';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'visible' => 'boolean',
            'remind_minutes' => 'integer',
            'notify_created' => 'boolean',
            'notify_updated' => 'boolean',
            'notify_deleted' => 'boolean',
        ];
    }
}
