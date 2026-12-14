<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

chdir(dirname(__DIR__));
require __DIR__ . '/../artisan';
