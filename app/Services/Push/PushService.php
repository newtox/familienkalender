<?php

namespace App\Services\Push;

use App\Models\User;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class PushService
{
    public function __construct(private VapidKeys $vapid)
    {
    }

    public function send(User $user, array $message): int
    {
        return $this->sendMany([[$user, $message]]);
    }

    public function sendMany(iterable $items): int
    {
        $queue = [];
        foreach ($items as [$user, $message]) {
            foreach ($user->pushSubscriptions as $subscription) {
                $queue[] = [$subscription, $this->payload($message)];
            }
        }

        return $queue ? $this->deliver($queue) : 0;
    }

    protected function deliver(array $queue): int
    {
        $factory = new HttpFactory;
        $webPush = new WebPush(
            $this->vapid->auth(),
            ['TTL' => 3600, 'urgency' => 'normal'],
            new Client(['timeout' => 10]),
            $factory,
            $factory,
            null,
            Log::channel(),
        );
        $byEndpoint = [];

        foreach ($queue as [$subscription, $payload]) {
            $byEndpoint[$subscription->endpoint] = $subscription;
            $webPush->queueNotification(Subscription::create([
                'endpoint' => $subscription->endpoint,
                'publicKey' => $subscription->public_key,
                'authToken' => $subscription->auth_token,
                'contentEncoding' => $subscription->content_encoding,
            ]), $payload);
        }

        $sent = 0;
        foreach ($webPush->flush() as $report) {
            $endpoint = $report->getEndpoint();
            if ($report->isSuccess()) {
                $sent++;
            } elseif ($report->isSubscriptionExpired()) {
                ($byEndpoint[$endpoint] ?? null)?->delete();
            } else {
                Log::warning('Push notification failed', ['reason' => $report->getReason()]);
            }
        }

        return $sent;
    }

    private function payload(array $message): string
    {
        return json_encode([
            'title' => $message['title'] ?? config('app.name'),
            'body' => $message['body'] ?? '',
            'url' => $message['url'] ?? route('home'),
            'tag' => $message['tag'] ?? null,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
