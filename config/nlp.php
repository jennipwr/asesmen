<?php

return [
    'base_url' => env('NLP_BASE_URL'),
    'extract_path' => env('NLP_EXTRACT_PATH', '/extract'),
    'generate_path' => env('NLP_GENERATE_PATH', '/generate'),
    'review_path' => env('NLP_REVIEW_PATH', '/review'),
    'timeout' => (int) env('NLP_TIMEOUT', 30),
];
