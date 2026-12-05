<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PasswordResetRequest extends Model
{
    public const REQUEST_DAYS = 7;

    public const APPROVED_HOURS = 24;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('expires_at', '>', now());
    }

    public function scopePending(Builder $query): void
    {
        $query->active()->whereNull('approved_at');
    }

    public function isApproved(): bool
    {
        return $this->approved_at !== null && $this->expires_at->isFuture();
    }

    public function matches(string $token): bool
    {
        return hash_equals($this->token_hash, hash('sha256', $token));
    }

    public function approve(User $admin): void
    {
        $this->forceFill([
            'approved_at' => now(),
            'approved_by' => $admin->id,
            'expires_at' => now()->addHours(self::APPROVED_HOURS),
        ])->save();
    }

    public function device(): string
    {
        $agent = (string) $this->user_agent;

        $os = match (true) {
            str_contains($agent, 'iPhone') => 'iPhone',
            str_contains($agent, 'iPad') => 'iPad',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS') => 'Mac',
            str_contains($agent, 'Linux') => 'Linux',
            default => null,
        };

        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'SamsungBrowser/') => 'Samsung Internet',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => null,
        };

        return implode(' · ', array_filter([$os, $browser])) ?: '–';
    }
}
