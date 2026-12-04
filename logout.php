<?php
// logout.php – ACTIVITY 1: FULLY destroy the session.
declare(strict_types=1);
require __DIR__ . '/includes/init.php';

// 1. Clear all session variables.
$_SESSION = [];

// 2. Delete the session cookie in the browser.
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

// 3. Destroy the session on the server.
session_destroy();

// 4. Redirect to the login page and stop.
header('Location: login.php');
exit;
