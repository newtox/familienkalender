<?php

namespace Tests;

use App\Models\Calendar;
use App\Models\CalendarMember;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function calendarFor(User $owner, string $name = 'Familie'): Calendar
    {
        $calendar = new Calendar(['name' => $name, 'color' => '#2563eb']);
        $calendar->owner()->associate($owner);
        $calendar->save();
        $calendar->members()->attach($owner->id, ['role' => CalendarMember::OWNER, 'status' => 'accepted']);

        return $calendar;
    }

    protected function addMember(Calendar $calendar, User $user, string $role, string $status = 'accepted'): void
    {
        $calendar->members()->attach($user->id, ['role' => $role, 'status' => $status]);
    }
}
