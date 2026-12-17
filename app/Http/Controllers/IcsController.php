<?php

namespace App\Http\Controllers;

use App\Models\Calendar;
use App\Services\Ics\IcsWriter;
use Illuminate\Http\Response;

class IcsController extends Controller
{
    /**
     * Serves the calendar for subscribing in other apps. The secret token in the link is the only access check,
     * and only recent and upcoming events are included.
     */
    public function __invoke(IcsWriter $writer, string $token): Response
    {
        $calendar = Calendar::where('ics_token', $token)->firstOrFail();

        return response($writer->write($calendar, recentOnly: true), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="'.str($calendar->name)->slug().'.ics"',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /**
     * Downloads the whole calendar as an .ics file.
     */
    public function export(IcsWriter $writer, Calendar $calendar): Response
    {
        abort_unless(auth()->user()->can('view', $calendar), 403);

        return response($writer->write($calendar), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.(str($calendar->name)->slug('-', 'de') ?: 'kalender').'.ics"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
