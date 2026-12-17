<?php

namespace App\Services\Ics;

use Carbon\CarbonImmutable;
use DateTimeZone;
use Throwable;

class IcsReader
{
    // Outlook/Exchange exports use Windows time zone names in TZID instead of IANA names.
    private const WINDOWS_ZONES = [
        'W. Europe Standard Time' => 'Europe/Berlin',
        'Central Europe Standard Time' => 'Europe/Budapest',
        'Romance Standard Time' => 'Europe/Paris',
        'Central European Standard Time' => 'Europe/Warsaw',
        'GMT Standard Time' => 'Europe/London',
        'Greenwich Standard Time' => 'Atlantic/Reykjavik',
        'E. Europe Standard Time' => 'Europe/Chisinau',
        'FLE Standard Time' => 'Europe/Kiev',
        'GTB Standard Time' => 'Europe/Bucharest',
        'Russian Standard Time' => 'Europe/Moscow',
        'Turkey Standard Time' => 'Europe/Istanbul',
        'Eastern Standard Time' => 'America/New_York',
        'Central Standard Time' => 'America/Chicago',
        'Mountain Standard Time' => 'America/Denver',
        'Pacific Standard Time' => 'America/Los_Angeles',
        'UTC' => 'UTC',
    ];

    private string $zone;

    public function __construct()
    {
        $this->zone = config('app.timezone');
    }

    /**
     * Reads an .ics file and returns the calendar name and its events.
     * Cancelled events and events without a valid start are skipped.
     *
     * @return array{name: string|null, events: list<array<string, mixed>>}
     */
    public function read(string $content): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split('/\r\n|\n|\r/', $content);
        $unfolded = [];
        foreach ($lines as $line) {
            if ($line !== '' && ($line[0] === ' ' || $line[0] === "\t") && $unfolded) {
                $unfolded[count($unfolded) - 1] .= substr($line, 1);
            } elseif ($line !== '') {
                $unfolded[] = $line;
            }
        }

        $calendarName = null;
        $events = [];
        $current = null;
        $depth = 0;

        foreach ($unfolded as $line) {
            [$name, $params, $value] = $this->parseLine($line);

            if ($name === 'BEGIN') {
                if (strtoupper($value) === 'VEVENT' && $current === null) {
                    $current = [];
                    $depth = 0;
                } elseif ($current !== null) {
                    $depth++;
                }
                continue;
            }

            if ($name === 'END') {
                if ($current !== null && $depth > 0) {
                    $depth--;
                } elseif ($current !== null && strtoupper($value) === 'VEVENT') {
                    $events[] = $current;
                    $current = null;
                }
                continue;
            }

            if ($current === null) {
                if ($name === 'X-WR-CALNAME') {
                    $calendarName = $this->unescape($value);
                }
                continue;
            }

            if ($depth === 0) {
                $current[$name][] = ['params' => $params, 'value' => $value];
            }
        }

        return [
            'name' => $calendarName,
            'events' => array_values(array_filter(array_map(fn ($event) => $this->event($event), $events))),
        ];
    }

    /**
     * Splits a line into the property name, its parameters and the value.
     * Colons inside quoted parameters don't count as the separator.
     *
     * @return array{0: string, 1: array<string, string>, 2: string}
     */
    private function parseLine(string $line): array
    {
        $colon = null;
        $quoted = false;
        $length = strlen($line);
        for ($i = 0; $i < $length; $i++) {
            if ($line[$i] === '"') {
                $quoted = ! $quoted;
            } elseif ($line[$i] === ':' && ! $quoted) {
                $colon = $i;
                break;
            }
        }

        if ($colon === null) {
            return ['', [], ''];
        }

        $head = substr($line, 0, $colon);
        $value = substr($line, $colon + 1);
        $parts = str_getcsv($head, ';', '"', '');
        $name = strtoupper(array_shift($parts));
        $params = [];
        foreach ($parts as $part) {
            [$key, $paramValue] = array_pad(explode('=', $part, 2), 2, '');
            $params[strtoupper($key)] = trim($paramValue, '"');
        }

        return [$name, $params, $value];
    }

    /**
     * Turns the raw properties of a VEVENT into an event.
     * Missing end times are taken from the duration or set to a sensible default.
     * Null if the event is cancelled or has no valid start.
     *
     * @param  array<string, list<array{params: array<string, string>, value: string}>>  $raw
     * @return array<string, mixed>|null
     */
    private function event(array $raw): ?array
    {
        $first = fn (string $key) => $raw[$key][0] ?? null;

        $status = strtoupper((string) ($first('STATUS')['value'] ?? ''));
        $start = $first('DTSTART');
        if ($status === 'CANCELLED' || ! $start) {
            return null;
        }

        $allDay = $this->isDate($start);
        $startsAt = $this->date($start, $allDay);
        if (! $startsAt) {
            return null;
        }

        $end = $first('DTEND');
        $endsAt = $end ? $this->date($end, $allDay) : null;
        if (! $endsAt && ($duration = $first('DURATION'))) {
            $endsAt = $this->addDuration($startsAt, $duration['value']);
        }
        $endsAt ??= $allDay ? $startsAt->addDay() : $startsAt;
        if ($endsAt->lt($startsAt)) {
            $endsAt = $startsAt;
        }
        // DTEND is exclusive, an all-day event always ends at least one day after it starts.
        if ($allDay && $endsAt->eq($startsAt)) {
            $endsAt = $startsAt->addDay();
        }

        $location = $first('LOCATION') ? trim($this->unescape($first('LOCATION')['value'])) : null;
        $geo = $first('GEO') ? array_map('trim', explode(';', $first('GEO')['value'])) : null;
        $recurrenceId = $first('RECURRENCE-ID');

        $event = [
            'uid' => $first('UID') ? mb_substr(trim($first('UID')['value']), 0, 250) : null,
            'title' => mb_substr(trim($this->unescape((string) ($first('SUMMARY')['value'] ?? ''))), 0, 200) ?: '–',
            'description' => $first('DESCRIPTION') ? mb_substr(trim($this->unescape($first('DESCRIPTION')['value'])), 0, 5000) ?: null : null,
            'location_name' => $location ? mb_substr($location, 0, 250) : null,
            'location_lat' => $geo && count($geo) === 2 && is_numeric($geo[0]) && is_numeric($geo[1]) ? (float) $geo[0] : null,
            'location_lng' => $geo && count($geo) === 2 && is_numeric($geo[0]) && is_numeric($geo[1]) ? (float) $geo[1] : null,
            'all_day' => $allDay,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'rrule' => null,
            'repeat_until' => null,
            'exdates' => [],
            'recurrence_date' => $recurrenceId ? $this->date($recurrenceId, $this->isDate($recurrenceId))?->toDateString() : null,
        ];

        if (! $recurrenceId && ($rule = $first('RRULE'))) {
            [$event['rrule'], $event['repeat_until']] = $this->rule($rule['value'], $allDay);
            if ($event['rrule']) {
                foreach ($raw['EXDATE'] ?? [] as $exdate) {
                    foreach (explode(',', $exdate['value']) as $value) {
                        $date = $this->date(['params' => $exdate['params'], 'value' => trim($value)], $this->isDate(['params' => $exdate['params'], 'value' => trim($value)]));
                        if ($date) {
                            $event['exdates'][] = $date->toDateString();
                        }
                    }
                }
                $event['exdates'] = array_values(array_unique($event['exdates']));
                sort($event['exdates']);
            }
        }

        return $event;
    }

    /**
     * Keeps only the parts of an RRULE this app supports and splits off UNTIL as a date.
     * Returns no rule for frequencies other than daily, weekly, monthly and yearly.
     *
     * @return array{0: string|null, 1: CarbonImmutable|null}
     */
    private function rule(string $value, bool $allDay): array
    {
        $parts = [];
        foreach (explode(';', $value) as $chunk) {
            [$key, $part] = array_pad(explode('=', $chunk, 2), 2, null);
            if ($key && $part !== null && $part !== '') {
                $parts[strtoupper(trim($key))] = strtoupper(trim($part));
            }
        }

        if (! in_array($parts['FREQ'] ?? null, ['DAILY', 'WEEKLY', 'MONTHLY', 'YEARLY'], true)) {
            return [null, null];
        }

        $until = null;
        if (isset($parts['UNTIL'])) {
            $until = $this->date(['params' => [], 'value' => $parts['UNTIL']], strlen($parts['UNTIL']) === 8)?->startOfDay();
            unset($parts['UNTIL']);
        }

        $allowed = ['FREQ', 'INTERVAL', 'COUNT', 'BYDAY', 'BYMONTHDAY', 'BYMONTH', 'BYSETPOS', 'BYYEARDAY', 'BYWEEKNO', 'WKST'];
        $kept = [];
        foreach ($allowed as $key) {
            if (isset($parts[$key]) && preg_match('/^[A-Z0-9,+\-]+$/', $parts[$key])) {
                $kept[] = $key.'='.$parts[$key];
            }
        }

        // RFC 5545 forbids COUNT and UNTIL together; UNTIL wins.
        if (isset($parts['COUNT']) && $until) {
            $kept = array_values(array_filter($kept, fn ($k) => ! str_starts_with($k, 'COUNT=')));
        }

        return [mb_substr(implode(';', $kept), 0, 250), $until];
    }

    /**
     * Whether the property is a date without a time, which makes the event all-day.
     *
     * @param  array{params: array<string, string>, value: string}  $property
     */
    private function isDate(array $property): bool
    {
        return strtoupper($property['params']['VALUE'] ?? '') === 'DATE' || preg_match('/^\d{8}$/', trim($property['value']));
    }

    /**
     * Reads a date or date-time in the app's time zone.
     * Times in UTC or another time zone are converted, null if the value can't be read.
     *
     * @param  array{params: array<string, string>, value: string}  $property
     * @param  bool  $allDay
     */
    private function date(array $property, bool $allDay): ?CarbonImmutable
    {
        $value = trim($property['value']);

        try {
            if ($allDay) {
                if (! preg_match('/^(\d{8})/', $value, $m)) {
                    return null;
                }

                return CarbonImmutable::createFromFormat('!Ymd', $m[1], $this->zone);
            }

            if (! preg_match('/^(\d{8}T\d{4,6})(Z?)$/i', $value, $m)) {
                if (preg_match('/^\d{8}$/', $value)) {
                    return CarbonImmutable::createFromFormat('!Ymd', $value, $this->zone);
                }

                return null;
            }

            $stamp = strlen($m[1]) === 13 ? $m[1].'00' : $m[1];
            $zone = $m[2] !== '' ? 'UTC' : $this->zoneFor($property['params']['TZID'] ?? null);

            return CarbonImmutable::createFromFormat('Ymd\THis', strtoupper($stamp), $zone)->setTimezone($this->zone);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Turns a TZID into a time zone PHP knows, also Windows names and prefixed names.
     * Falls back to the app's time zone.
     */
    private function zoneFor(?string $tzid): string
    {
        if (! $tzid) {
            return $this->zone;
        }

        $tzid = trim($tzid, '"/ ');
        if (isset(self::WINDOWS_ZONES[$tzid])) {
            return self::WINDOWS_ZONES[$tzid];
        }

        try {
            new DateTimeZone($tzid);

            return $tzid;
        } catch (Throwable) {
            foreach (DateTimeZone::listIdentifiers() as $identifier) {
                // Some clients prefix the zone, e.g. "/mozilla.org/20050126_1/Europe/Berlin".
                if (str_ends_with($tzid, $identifier)) {
                    return $identifier;
                }
            }

            return $this->zone;
        }
    }

    /**
     * Adds an ISO 8601 duration like PT1H30M to the start. Negative or unreadable durations are ignored.
     */
    private function addDuration(CarbonImmutable $start, string $duration): CarbonImmutable
    {
        if (! preg_match('/^([+-])?P(?:(\d+)W)?(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?)?$/i', trim($duration), $m)) {
            return $start;
        }

        $seconds = ((int) ($m[2] ?? 0)) * 604800 + ((int) ($m[3] ?? 0)) * 86400 + ((int) ($m[4] ?? 0)) * 3600 + ((int) ($m[5] ?? 0)) * 60 + (int) ($m[6] ?? 0);

        return ($m[1] ?? '') === '-' ? $start : $start->addSeconds($seconds);
    }

    /**
     * Undoes the escaping of text values, e.g. \n becomes a line break and \, a comma.
     */
    private function unescape(string $value): string
    {
        return preg_replace_callback('/\\\\([\\\;,nN])/', fn ($m) => strtolower($m[1]) === 'n' ? "\n" : $m[1], $value);
    }
}
