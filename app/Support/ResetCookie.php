<?php

namespace App\Support;

use App\Models\PasswordResetRequest;
use Illuminate\Support\Facades\Cookie;

class ResetCookie
{
    public const NAME = 'fk_reset';

    public static function current(): ?PasswordResetRequest
    {
        [$id, $token] = array_pad(explode('|', (string) request()->cookie(self::NAME), 2), 2, null);

        if (! $id || ! $token) {
            return null;
        }

        $resetRequest = PasswordResetRequest::active()->with('user')->find((int) $id);

        return $resetRequest && $resetRequest->matches($token) ? $resetRequest : null;
    }

    public static function store(PasswordResetRequest $resetRequest, string $token): void
    {
        Cookie::queue(self::NAME, $resetRequest->id.'|'.$token, PasswordResetRequest::REQUEST_DAYS * 24 * 60);
    }

    public static function forget(): void
    {
        Cookie::queue(Cookie::forget(self::NAME));
    }
}
