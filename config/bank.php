<?php

declare(strict_types=1);

return [
    'throttle' => [
        'store' => env('BANK_THROTTLE_STORE'),
        'max_wait' => 35,
    ],
];
