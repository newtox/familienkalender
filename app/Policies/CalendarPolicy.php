<?php

namespace App\Policies;

use App\Models\Calendar;
use App\Models\CalendarMember;
use App\Models\User;

class CalendarPolicy
{
    /**
     * Members who accepted the invitation can see the calendar.
     */
    public function view(User $user, Calendar $calendar): bool
    {
        return $calendar->roleOf($user) !== null;
    }

    /**
     * Only the owner can change the calendar's settings and members.
     */
    public function manage(User $user, Calendar $calendar): bool
    {
        return $calendar->roleOf($user) === CalendarMember::OWNER;
    }

    /**
     * Owners and editors can create, change and delete events.
     */
    public function editEvents(User $user, Calendar $calendar): bool
    {
        return in_array($calendar->roleOf($user), [CalendarMember::OWNER, CalendarMember::EDITOR], true);
    }
}
