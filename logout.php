<?php
// Ends the HR manager session. Author: Nguyen Truong Minh Thuy.
require_once 'session.php';

// POST with the CSRF token only, so another site cannot log the user out.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    $cookie = session_get_cookie_params();
    unset($cookie['lifetime']); // setcookie() does not accept this key
    setcookie(session_name(), '', ['expires' => 1] + $cookie);
    session_destroy();
}

header('Location: login.php');
exit;
