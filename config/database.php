<?php

return [
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => getenv('DB_PORT') ?: '3306',
    'database' => getenv('DB_NAME') ?: 'apartman',
    'username' => getenv('DB_USER') ?: 'apartman1',
    'password' => getenv('DB_PASS') ?: 'apartman123',
    'charset' => 'utf8mb4',
];
