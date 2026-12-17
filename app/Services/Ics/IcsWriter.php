<?php

namespace App\Services\Ics;

use App\Models\Calendar;
use App\Models\Event;
use Carbon\CarbonImmutable;

class IcsWriter
{
    /**
     * Writes the calendar as an .ics file with all events, series and excluded dates.
     * With recentOnly, events that ended more than a year ago are left out. Series are always included.
     */
    public function write(Calendar $calendar, bool $recentOnly = false): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//newtox//Familienkalender//DE',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.$this->escape($calendar->name),
            'X-WR-TIMEZONE:'.config('app.timezone'),
            'REFRESH-INTERVAL;VALUE=DURATION:PT30M',
            'X-PUBLISHED-TTL:PT30M',
            ...$this->timezoneBlock(),
        ];
        $tzid = config('app.timezone');

        $host = parse_url(config('app.url'), PHP_URL_HOST) ?: 'familienkalender';

        $calendar->events()
            ->when($recentOnly, fn ($query) => $query->where(fn ($q) => $q->where('ends_at', '>=', now()->subYear())->orWhereNotNull('rrule')))
            ->orderBy('starts_at')
            ->each(function (Event $event) use (&$lines, $host, $tzid) {
                $lines[] = 'BEGIN:VEVENT';
                $lines[] = 'UID:'.($event->ics_uid ?: "event-{$event->id}@{$host}");
                $lines[] = 'DTSTAMP:'.$this->utc($event->updated_at ?? now());
                $lines[] = 'LAST-MODIFIED:'.$this->utc($event->updated_at ?? now());

                if ($event->all_day) {
                    $lines[] = 'DTSTART;VALUE=DATE:'.$event->starts_at->format('Ymd');
                    $lines[] = 'DTEND;VALUE=DATE:'.$event->ends_at->format('Ymd');
                } else {
                    $lines[] = "DTSTART;TZID={$tzid}:".$event->starts_at->format('Ymd\\THis');
                    $lines[] = "DTEND;TZID={$tzid}:".$event->ends_at->format('Ymd\\THis');
                }

                if ($event->isRecurring()) {
                    $rule = $event->rrule;
                    if ($event->repeat_until) {
                        $rule .= ';UNTIL='.($event->all_day
                            ? $event->repeat_until->format('Ymd')
                            : $this->utc($event->repeat_until->endOfDay()));
                    }
                    $lines[] = 'RRULE:'.$rule;

                    foreach ($event->exdates ?? [] as $date) {
                        $lines[] = $event->all_day
                            ? 'EXDATE;VALUE=DATE:'.str_replace('-', '', $date)
                            : "EXDATE;TZID={$tzid}:".str_replace('-', '', $date).'T'.$event->starts_at->format('His');
                    }
                }

                $lines[] = 'SUMMARY:'.$this->escape($event->title);
                if ($event->description) {
                    $lines[] = 'DESCRIPTION:'.$this->escape($event->description);
                }
                if ($event->location_name) {
                    $location = $event->location_name;
                    if ($event->location_address && $event->location_address !== $event->location_name) {
                        $location .= ', '.$event->location_address;
                    }
                    $lines[] = 'LOCATION:'.$this->escape($location);
                }
                if ($event->location_lat !== null && $event->location_lng !== null) {
                    $lines[] = sprintf('GEO:%F;%F', $event->location_lat, $event->location_lng);
                }
                $lines[] = 'END:VEVENT';
            }, 200);

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map(fn ($line) => $this->fold($line), $lines))."\r\n";
    }

    /**
     * The VTIMEZONE block for Europe/Berlin, so other apps know the summer time rules.
     * Empty for any other time zone.
     *
     * @return list<string>
     */
    private function timezoneBlock(): array
    {
        if (config('app.timezone') !== 'Europe/Berlin') {
            return [];
        }

        return [
            'BEGIN:VTIMEZONE',
            'TZID:Europe/Berlin',
            'BEGIN:DAYLIGHT',
            'TZOFFSETFROM:+0100',
            'TZOFFSETTO:+0200',
            'TZNAME:CEST',
            'DTSTART:19700329T020000',
            'RRULE:FREQ=YEARLY;BYMONTH=3;BYDAY=-1SU',
            'END:DAYLIGHT',
            'BEGIN:STANDARD',
            'TZOFFSETFROM:+0200',
            'TZOFFSETTO:+0100',
            'TZNAME:CET',
            'DTSTART:19701025T030000',
            'RRULE:FREQ=YEARLY;BYMONTH=10;BYDAY=-1SU',
            'END:STANDARD',
            'END:VTIMEZONE',
        ];
    }

    /**
     * Formats the date in UTC as ics wants it, e.g. 20260101T120000Z.
     */
    private function utc($date): string
    {
        return CarbonImmutable::instance($date)->utc()->format('Ymd\THis\Z');
    }

    /**
     * Escapes backslashes, semicolons, commas and line breaks in text values.
     */
    private function escape(string $text): string
    {
        return str_replace(["\\", ';', ',', "\r\n", "\n"], ["\\\\", '\;', '\,', '\n', '\n'], $text);
    }

    /**
     * Splits lines longer than 75 bytes, as the ics format requires. Never splits inside a character.
     */
    private function fold(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }

        $out = '';
        $current = '';
        foreach (mb_str_split($line) as $char) {
            if (strlen($current.$char) > ($out === '' ? 75 : 74)) {
                $out .= ($out === '' ? '' : "\r\n ").$current;
                $current = '';
            }
            $current .= $char;
        }

        return $out."\r\n ".$current;
    }
}
