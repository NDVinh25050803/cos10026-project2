<?php
// A logged-in manager adds another manager. Author: Nguyen Dang Vinh.
require_once 'auth.php';
require_once 'db_connect.php';

$username = '';
$errors = [];
// Set just before the redirect below, shown once.
$added = $_SESSION['manager_added'] ?? '';
unset($_SESSION['manager_added']);

$posted = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($posted && !csrf_ok()) {
    $errors[] = 'The form expired. Please try again.';
} elseif ($posted) {
    $username = trim((string) filter_input(INPUT_POST, 'username'));
    $password = (string) filter_input(INPUT_POST, 'password');

    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
        $errors[] = 'Username must be 3 to 50 letters, numbers, dots, dashes or underscores.';
    }
    // bcrypt ignores anything after 72 bytes.
    if (mb_strlen($password) < 8 || strlen($password) > 72) {
        $errors[] = 'Password must be 8 to 72 characters.';
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, 'INSERT INTO users (username, password_hash) VALUES (?, ?)');
        mysqli_stmt_bind_param($stmt, 'ss', $username, $hash);
        try {
            mysqli_stmt_execute($stmt);
            $_SESSION['manager_added'] = $username;
            header('Location: register.php', true, 303); // a refresh cannot add it twice
            exit;
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() !== 1062) { // 1062: the UNIQUE username already exists
                throw $e;
            }
            $errors[] = 'That username is already taken.';
        }
    }
}

$page_title = 'Add a Manager';
$page_description = 'Add another HR manager account.';
$page_keywords = 'SwinEduTech, HR, manager, register';
$page_author = 'Nguyen Dang Vinh';
$body_id = 'register-page';
include 'header.inc';
?>

  <main id="main-content">
    <p><a href="manage.php">Back to dashboard</a></p>
    <h1>Add a Manager</h1>
<?php if ($added): ?>
    <p class="form-success" role="status">Manager <?= $esc($added) ?> added.</p>
<?php endif; ?>
<?php foreach ($errors as $error): ?>
    <p class="form-error" role="alert"><?= $error ?></p>
<?php endforeach; ?>

    <form class="auth-form" method="post" action="register.php">
      <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="<?= $esc($username) ?>" required
               maxlength="50" aria-describedby="username-hint" autocomplete="off">
        <p class="hint" id="username-hint">3 to 50 letters, numbers, dots, dashes or underscores</p>
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required minlength="8" maxlength="72"
               aria-describedby="password-hint" autocomplete="new-password">
        <p class="hint" id="password-hint">8 to 72 characters</p>
      </div>
      <button type="submit" class="btn">Add manager</button>
    </form>
  </main>

<?php include 'footer.inc'; ?>
