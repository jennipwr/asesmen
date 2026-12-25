<?php

return [
    'auto_stock_factor' => (int) env('NLP_AUTO_STOCK_FACTOR', 2),
    'base_url' => env('NLP_BASE_URL'),
    'extract_path' => env('NLP_EXTRACT_PATH', '/extract'),
    'generate_path' => env('NLP_GENERATE_PATH', '/generate'),
    'review_path' => env('NLP_REVIEW_PATH', '/review'),
    'grade_path' => env('NLP_GRADE_PATH', '/grade-essay'),
    'review_timeout' => (int) env('NLP_REVIEW_TIMEOUT', 120),
    'grade_timeout' => (int) env('NLP_GRADE_TIMEOUT', 120),
    'timeout' => (int) env('NLP_TIMEOUT', 30),
];
