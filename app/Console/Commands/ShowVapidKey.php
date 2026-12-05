<?php

namespace App\Console\Commands;

use App\Services\Push\VapidKeys;
use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class ShowVapidKey extends Command
{
    protected $signature = 'push:vapid {--generate : Print a new key pair for VAPID_PUBLIC_KEY and VAPID_PRIVATE_KEY}';

    protected $description = 'Show the VAPID public key or generate a new key pair';

    public function handle(VapidKeys $keys): int
    {
        if ($this->option('generate')) {
            $pair = VAPID::createVapidKeys();
            $this->line('VAPID_PUBLIC_KEY='.$pair['publicKey']);
            $this->line('VAPID_PRIVATE_KEY='.$pair['privateKey']);

            return self::SUCCESS;
        }

        $this->line($keys->publicKey());

        return self::SUCCESS;
    }
}
