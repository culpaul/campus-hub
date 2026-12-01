<?php
require __DIR__ . '/../app/bootstrap.php';
require_post_with_csrf();

$_SESSION = [];
session_regenerate_id(true);
flash('You have logged out.');
redirect('login');
