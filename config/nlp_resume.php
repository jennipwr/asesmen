<?php

return [
    'enabled' => env('NLP_AUTO_RESUME_ENABLED', true),
    'interval' => (int) env('NLP_AUTO_RESUME_INTERVAL', 120),
    'max_hours' => (int) env('NLP_AUTO_RESUME_MAX_HOURS', 24),
];
