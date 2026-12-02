<?php
// Include at the top of pages for logged-in users only. Author: Nguyen Truong Minh Thuy. Idle timeout: Nguyen Dang Vinh.
require_once 'session.php';

header('Cache-Control: no-store'); // the Back button cannot show the page after logout

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
// Idle too long: end the session and ask to log in again.
if (time() - ($_SESSION['last_activity'] ?? 0) > IDLE_LIMIT) {
    $_SESSION = [];
    session_regenerate_id(true);
    header('Location: login.php?timeout=1');
    exit;
}
$_SESSION['last_activity'] = time();
