<?php

return [
    'public_key' => env('VAPID_PUBLIC_KEY'),
    'private_key' => env('VAPID_PRIVATE_KEY'),
    'subject' => env('VAPID_SUBJECT') ?: env('APP_URL', 'mailto:admin@example.com'),
    'keys_file' => storage_path('app/private/vapid.json'),
];
