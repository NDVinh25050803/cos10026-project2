<?php
// Starts the session with safe cookie settings. Author: Nguyen Truong Minh Thuy.
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,     // JavaScript cannot read the cookie
        'samesite' => 'Lax',    // sent when following a link here, not with POSTs from other sites
    ]);
    session_start();
}
