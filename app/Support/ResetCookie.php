<?php

namespace App\Support;

use App\Models\PasswordResetRequest;
use Illuminate\Support\Facades\Cookie;

class ResetCookie
{
    public const NAME = 'fk_reset';

    /**
     * The password reset request stored in this browser's cookie.
     * Null if there is none, it has expired or the token doesn't match.
     */
    public static function current(): ?PasswordResetRequest
    {
        [$id, $token] = array_pad(explode('|', (string) request()->cookie(self::NAME), 2), 2, null);

        if (! $id || ! $token) {
            return null;
        }

        $resetRequest = PasswordResetRequest::active()->with('user')->find((int) $id);

        return $resetRequest && $resetRequest->matches($token) ? $resetRequest : null;
    }

    /**
     * Remembers the request in a cookie, so the user can check its status later in the same browser.
     * The cookie stores the plain token, the database only its hash.
     */
    public static function store(PasswordResetRequest $resetRequest, string $token): void
    {
        Cookie::queue(self::NAME, $resetRequest->id.'|'.$token, PasswordResetRequest::REQUEST_DAYS * 24 * 60);
    }

    public static function forget(): void
    {
        Cookie::queue(Cookie::forget(self::NAME));
    }
}
