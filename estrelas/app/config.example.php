<?php
return [
    'dsn' => 'mysql:host=localhost;dbname=CPANEL_DATABASE;charset=utf8mb4',
    'db_user' => 'CPANEL_USER',
    'db_password' => 'CHANGE_ME',
    'https_only' => true,
    'session_minutes' => 30,
];
// SQLite local:
// 'dsn' => 'sqlite:' . dirname(__DIR__) . '/review.sqlite', 'https_only' => false
