<?php

namespace Tests\Fakes;

use App\Services\Push\PushService;

class FakePushService extends PushService
{
    public array $sent = [];

    protected function deliver(array $queue): int
    {
        foreach ($queue as [$subscription, $payload]) {
            $this->sent[] = ['user_id' => $subscription->user_id, ...json_decode($payload, true)];
        }

        return count($queue);
    }

    public function titlesFor(int $userId): array
    {
        return array_values(array_map(fn ($m) => $m['title'], array_filter($this->sent, fn ($m) => $m['user_id'] === $userId)));
    }
}
