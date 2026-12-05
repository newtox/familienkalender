<?php

namespace App\Console\Commands;

use App\Services\Push\ReminderService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Send push reminders for upcoming events';

    public function handle(ReminderService $reminders): int
    {
        $sent = $reminders->send(CarbonImmutable::now());
        $this->info("Sent {$sent} reminder(s).");

        return self::SUCCESS;
    }
}
