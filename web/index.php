<?php
require __DIR__ . '/includes/auth.php';

$user = current_user();
header('Location: ' . ($user ? home_url($user['role']) : BASE . '/login.php'));
