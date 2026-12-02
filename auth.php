<?php
// Include at the top of pages for logged-in users only. Author: Nguyen Truong Minh Thuy.
require_once 'session.php';

header('Cache-Control: no-store'); // the Back button cannot show the page after logout

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
