<?php

return [
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
    ],
    'unsplash' => [
        'access_key' => env('UNSPLASH_ACCESS_KEY'),
    ],
];
