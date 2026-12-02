<?php
// Starts the session with safe cookie settings. Author: Nguyen Truong Minh Thuy. CSRF token: Nguyen Dang Vinh.
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,     // JavaScript cannot read the cookie
        'samesite' => 'Lax',    // sent when following a link here, not with POSTs from other sites
    ]);
    session_start();
}

const IDLE_LIMIT = 15 * 60; // seconds idle before auth.php logs a manager out

// One token per session. Every POST form sends it back, so another site cannot post for the user.
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function csrf_ok(): bool
{
    return hash_equals($_SESSION['csrf'], (string) filter_input(INPUT_POST, 'csrf'));
}
