<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RRule\RRule;

class Event extends Model
{
    use HasFactory;

    public const FREQUENCIES = ['DAILY', 'WEEKLY', 'MONTHLY', 'YEARLY'];

    protected $fillable = [
        'title', 'color', 'description',
        'location_name', 'location_address', 'location_place_id', 'location_lat', 'location_lng',
        'starts_at', 'ends_at', 'all_day', 'rrule', 'repeat_until', 'exdates',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'repeat_until' => 'immutable_datetime',
            'all_day' => 'boolean',
            'exdates' => 'array',
            'location_lat' => 'float',
            'location_lng' => 'float',
        ];
    }

    public function calendar(): BelongsTo
    {
        return $this->belongsTo(Calendar::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Whether the event repeats.
     */
    public function isRecurring(): bool
    {
        return filled($this->rrule);
    }

    /**
     * Limits the query to events that may take place between from and to.
     * For series this is only a rough filter, occurrenceStartsBetween() finds the actual dates.
     */
    public function scopeOverlapping(Builder $query, CarbonImmutable $from, CarbonImmutable $to): void
    {
        $query->where('starts_at', '<', $to)->where(function (Builder $q) use ($from) {
            $q->where(fn (Builder $single) => $single->whereNull('rrule')->where('ends_at', '>', $from))
                ->orWhere(fn (Builder $series) => $series->whereNotNull('rrule')
                    ->where(fn (Builder $u) => $u->whereNull('repeat_until')->orWhere('repeat_until', '>=', $from->startOfDay())));
        });
    }

    public function durationInSeconds(): int
    {
        return max(0, $this->ends_at->getTimestamp() - $this->starts_at->getTimestamp());
    }

    /**
     * Builds the repeat rule of the series, starting at the event and ending at repeat_until.
     * Null if the event doesn't repeat.
     */
    public function buildRule(): ?RRule
    {
        if (! $this->isRecurring()) {
            return null;
        }

        $parts = [];
        foreach (explode(';', $this->rrule) as $chunk) {
            [$key, $value] = array_pad(explode('=', $chunk, 2), 2, null);
            if ($key && $value !== null) {
                $parts[strtoupper($key)] = $value;
            }
        }

        $parts['DTSTART'] = $this->starts_at->toDateTime();
        if ($this->repeat_until) {
            $parts['UNTIL'] = $this->repeat_until->endOfDay()->toDateTime();
        }

        return new RRule($parts);
    }

    /**
     * The start times of all occurrences that overlap the time span, without the excluded dates.
     * A single event gives at most one start time.
     *
     * @return list<CarbonImmutable>
     */
    public function occurrenceStartsBetween(CarbonImmutable $from, CarbonImmutable $to): array
    {
        if (! $this->isRecurring()) {
            return $this->starts_at < $to && $this->ends_at > $from ? [$this->starts_at] : [];
        }

        $excluded = array_flip($this->exdates ?? []);
        $windowStart = $from->subSeconds($this->durationInSeconds() ?: 1);
        $starts = [];

        foreach ($this->buildRule()->getOccurrencesBetween($windowStart->toDateTime(), $to->toDateTime(), 1000) as $occurrence) {
            $start = CarbonImmutable::instance($occurrence)->setTimezone(config('app.timezone'));
            if (isset($excluded[$start->toDateString()])) {
                continue;
            }
            $end = $start->addSeconds($this->durationInSeconds());
            if ($start < $to && ($end > $from || $start->eq($from))) {
                $starts[] = $start;
            }
        }

        return $starts;
    }

    /**
     * Takes a single date out of the series, e.g. when that occurrence is deleted or edited on its own.
     *
     * @param  string  $date  The date as Y-m-d.
     */
    public function excludeDate(string $date): void
    {
        $dates = $this->exdates ?? [];
        if (! in_array($date, $dates, true)) {
            $dates[] = $date;
            sort($dates);
        }
        $this->exdates = $dates;
        $this->save();
    }
}
