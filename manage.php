<?php
// HR manager dashboard, logged-in users only. Author: Nguyen Truong Minh Thuy.
require_once 'auth.php';

$page_title = 'HR Manager Dashboard';
$page_description = 'Manage expressions of interest for SwinEduTech jobs.';
$page_keywords = 'SwinEduTech, HR, manage, EOI';
$page_author = 'Nguyen Truong Minh Thuy';
$body_id = 'manage-page';
$page_style = <<<'CSS'
    .session-bar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: var(--space-md);
    }
CSS;
include 'header.inc';
?>

  <main id="main-content">
    <div class="session-bar">
      <p>Logged in as <strong><?= $esc($_SESSION['username']) ?></strong></p>
      <form method="post" action="logout.php">
        <button type="submit" class="btn">Log out</button>
      </form>
    </div>
    <h1>HR Manager Dashboard</h1>
    <p><a href="register.php">Add a manager</a></p>
  </main>

<?php include 'footer.inc'; ?>
