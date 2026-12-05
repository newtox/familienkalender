<?php

namespace App\Services\Push;

use Illuminate\Support\Facades\File;
use Minishlink\WebPush\VAPID;

class VapidKeys
{
    private ?array $keys = null;

    public function publicKey(): string
    {
        return $this->keys()['publicKey'];
    }

    public function auth(): array
    {
        $subject = (string) config('webpush.subject');
        if (! str_starts_with($subject, 'mailto:') && ! str_starts_with($subject, 'https://')) {
            $subject = str_contains($subject, '@') ? 'mailto:'.$subject : 'mailto:admin@'.(parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost');
        }

        return ['VAPID' => ['subject' => $subject, ...$this->keys()]];
    }

    private function keys(): array
    {
        if ($this->keys) {
            return $this->keys;
        }

        if (config('webpush.public_key') && config('webpush.private_key')) {
            return $this->keys = ['publicKey' => config('webpush.public_key'), 'privateKey' => config('webpush.private_key')];
        }

        $file = config('webpush.keys_file');
        if (File::exists($file)) {
            $stored = json_decode(File::get($file), true);
            if (isset($stored['publicKey'], $stored['privateKey'])) {
                return $this->keys = $stored;
            }
        }

        $created = VAPID::createVapidKeys();
        File::ensureDirectoryExists(dirname($file));
        File::put($file, json_encode($created));

        return $this->keys = $created;
    }
}
