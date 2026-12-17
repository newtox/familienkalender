<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const SUPPORTED = ['de', 'en'];

    /**
     * Sets the language from the user's setting, the session or the browser, in that order.
     * Falls back to German.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale
            ?? $request->session()->get('locale')
            ?? $this->browserLocale($request)
            ?? config('app.locale');

        app()->setLocale(in_array($locale, self::SUPPORTED, true) ? $locale : 'de');

        return $next($request);
    }

    /**
     * The first supported language from the browser's Accept-Language header, or null if none fits.
     */
    private function browserLocale(Request $request): ?string
    {
        foreach ($request->getLanguages() as $language) {
            $short = strtolower(substr($language, 0, 2));
            if (in_array($short, self::SUPPORTED, true)) {
                return $short;
            }
        }

        return null;
    }
}
