<?php
// HR manager login. Author: Nguyen Truong Minh Thuy. Lockout: Nguyen Dang Vinh.
require_once 'session.php';
require_once 'db_connect.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: manage.php');
    exit;
}

const MAX_ATTEMPTS = 3;
const LOCKED_MESSAGE = 'Too many failed logins. Try again in 5 minutes.';

$username = '';
$error = isset($_GET['timeout']) ? 'You were logged out after ' . IDLE_LIMIT / 60 . ' minutes without activity. Please log in again.' : '';

$posted = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($posted && !csrf_ok()) {
    $error = 'The form expired. Please try again.';
} elseif ($posted) {
    // filter_input() gives false for an array instead of a PHP warning.
    $username = trim((string) filter_input(INPUT_POST, 'username'));
    $password = (string) filter_input(INPUT_POST, 'password');
    // Lock checked with NOW() in SQL, the same clock that set locked_until.
    $stmt = mysqli_prepare($conn, 'SELECT id, username, password_hash, failed_attempts,
                                   locked_until > NOW() AS locked FROM users WHERE username = ?');
    mysqli_stmt_bind_param($stmt, 's', $username);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($user && $user['locked']) {
        $error = LOCKED_MESSAGE;
    } elseif ($user && password_verify($password, $user['password_hash'])) {
        $stmt = mysqli_prepare($conn, 'UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $user['id']);
        mysqli_stmt_execute($stmt);
        session_regenerate_id(true); // new id so an old one cannot be reused
        $_SESSION['csrf'] = bin2hex(random_bytes(32)); // new token too
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['last_activity'] = time();
        header('Location: manage.php');
        exit;
    } elseif ($user) {
        // Counted in one SQL statement so parallel requests cannot skip the lock.
        // The 3rd miss locks for 5 minutes and resets the count.
        // locked_until is set first, so it still reads the old count.
        // A late request skips a locked row, so it cannot undo the lock.
        $last = MAX_ATTEMPTS - 1; // misses already counted when this one is the 3rd
        $stmt = mysqli_prepare($conn, 'UPDATE users SET
            locked_until = IF(failed_attempts >= ?, NOW() + INTERVAL 5 MINUTE, NULL),
            failed_attempts = IF(failed_attempts >= ?, 0, failed_attempts + 1)
            WHERE id = ? AND (locked_until IS NULL OR locked_until <= NOW())');
        mysqli_stmt_bind_param($stmt, 'iii', $last, $last, $user['id']);
        mysqli_stmt_execute($stmt);
        $error = $user['failed_attempts'] >= $last ? LOCKED_MESSAGE : 'Invalid username or password.';
    } else {
        // Same message as a wrong password, so it does not reveal which usernames exist.
        $error = 'Invalid username or password.';
    }
}

$page_title = 'HR Manager Login';
$page_description = 'Login page for SwinEduTech HR managers.';
$page_keywords = 'SwinEduTech, HR, manager, login';
$page_author = 'Nguyen Truong Minh Thuy';
$body_id = 'login-page';
include 'header.inc';
?>

  <main id="main-content">
    <h1>HR Manager Login</h1>
<?php if ($error): ?>
    <p class="form-error" role="alert"><?= $error ?></p>
<?php endif; ?>

    <form class="auth-form" method="post" action="login.php">
      <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="<?= $esc($username) ?>" required autocomplete="username">
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
      </div>
      <button type="submit" class="btn">Log in</button>
    </form>
  </main>

<?php include 'footer.inc'; ?>
