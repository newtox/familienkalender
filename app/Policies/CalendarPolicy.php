<?php

namespace App\Policies;

use App\Models\Calendar;
use App\Models\CalendarMember;
use App\Models\User;

class CalendarPolicy
{
    public function view(User $user, Calendar $calendar): bool
    {
        return $calendar->roleOf($user) !== null;
    }

    public function manage(User $user, Calendar $calendar): bool
    {
        return $calendar->roleOf($user) === CalendarMember::OWNER;
    }

    public function editEvents(User $user, Calendar $calendar): bool
    {
        return in_array($calendar->roleOf($user), [CalendarMember::OWNER, CalendarMember::EDITOR], true);
    }
}
