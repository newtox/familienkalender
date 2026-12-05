<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Calendar extends Model
{
    use HasFactory;

    public const COLORS = [
        '#2563eb', '#16a34a', '#dc2626', '#d97706', '#9333ea',
        '#db2777', '#0891b2', '#65a30d', '#ea580c', '#475569',
    ];

    protected $fillable = ['name', 'color', 'member_colors', 'description'];

    protected $casts = ['member_colors' => 'boolean'];

    protected $hidden = ['ics_token'];

    protected static function booted(): void
    {
        static::creating(function (Calendar $calendar) {
            $calendar->ics_token ??= Str::random(48);
        });
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(CalendarMember::class)
            ->withPivot(CalendarMember::PIVOT_COLUMNS)
            ->withTimestamps();
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function membership(User $user): ?CalendarMember
    {
        $member = $this->members()->whereKey($user->id)->first();

        return $member?->pivot;
    }

    public function roleOf(User $user): ?string
    {
        $membership = $this->membership($user);

        return $membership && $membership->status === 'accepted' ? $membership->role : null;
    }

    public function regenerateIcsToken(): void
    {
        $this->forceFill(['ics_token' => Str::random(48)])->save();
    }
}
