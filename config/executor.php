<?php

return [
    'image' => env('EXECUTOR_IMAGE', 'php:8.2-cli'),
    'timeout' => (int) env('EXECUTOR_TIMEOUT', 5),
    'memory' => '128m',
    'cpu' => '0.5',
    'max_output' => 65_536,
];
