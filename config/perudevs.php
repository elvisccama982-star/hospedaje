<?php

return [
    'url' => env('PERUDEVS_URL', 'https://api.perudevs.com'),
    'token' => env('PERUDEVS_TOKEN'),
    'timeout' => (int) env('PERUDEVS_TIMEOUT', 8),
];
