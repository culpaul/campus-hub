<?php
// XAMPP defaults. Change these if your MySQL user or password is different.
return [
    'dsn'  => getenv('DB_DSN')  ?: 'mysql:host=127.0.0.1;port=3307;dbname=campus_hub;charset=utf8mb4',
    'user' => getenv('DB_USER') ?: 'root',
    'pass' => getenv('DB_PASS') ?: '',
];
