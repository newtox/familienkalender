<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'locale'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const THEMES = ['system', 'light', 'dark'];

    public const ACCENTS = ['neutral', 'blue', 'green', 'red', 'orange', 'purple', 'pink', 'teal'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'is_admin' => 'boolean',
            'notify_invitations' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /**
     * All calendars the user is a member of or has been invited to.
     */
    public function calendars(): BelongsToMany
    {
        return $this->belongsToMany(Calendar::class)
            ->using(CalendarMember::class)
            ->withPivot(CalendarMember::PIVOT_COLUMNS)
            ->withTimestamps();
    }

    public function acceptedCalendars(): BelongsToMany
    {
        return $this->calendars()->wherePivot('status', 'accepted');
    }

    public function pendingInvitations(): BelongsToMany
    {
        return $this->calendars()->wherePivot('status', 'pending');
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function ownedCalendars(): HasMany
    {
        return $this->hasMany(Calendar::class, 'owner_id');
    }

    /**
     * Creates the user's own calendar with a color from the list and makes them its owner.
     */
    public function createPersonalCalendar(): Calendar
    {
        $calendar = new Calendar([
            'name' => __('calendars.personal', [], $this->locale),
            'color' => Calendar::COLORS[($this->id - 1) % count(Calendar::COLORS)],
        ]);
        $calendar->owner()->associate($this);
        $calendar->save();
        $calendar->members()->attach($this->id, ['role' => CalendarMember::OWNER, 'status' => 'accepted']);

        return $calendar;
    }

    /**
     * Whether an admin has approved the account.
     */
    public function isApproved(): bool
    {
        return $this->approved_at !== null;
    }

    /**
     * Limits the query to accounts an admin has approved.
     */
    public function scopeApproved(Builder $query): void
    {
        $query->whereNotNull('approved_at');
    }

    /**
     * Limits the query to accounts that are still waiting for approval.
     */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('approved_at');
    }
}
