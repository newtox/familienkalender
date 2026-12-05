<?php

return [
    ...require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php'),

    'attributes' => [
        'calendar_id' => 'calendar',
        'start_date' => 'start date',
        'start_time' => 'start time',
        'end_date' => 'end date',
        'end_time' => 'end time',
        'location_name' => 'location',
        'repeat_until' => 'end of repetition',
        'user_id' => 'user',
    ],
];
