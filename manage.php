<?php
// HR manager dashboard, logged-in users only. Author: Nguyen Truong Minh Thuy.
require_once 'auth.php';
require_once 'db_connect.php';

// Skill columns in the eoi table and how they are shown.
const SKILLS = [
    'skill_html_css' => 'HTML5 and CSS3', 'skill_javascript' => 'JavaScript',
    'skill_ui_ux' => 'UI/UX design', 'skill_python' => 'Python',
];

// A GET value as trimmed text. Missing values and arrays (?x[]=) become ''.
function get_param(string $name): string
{
    return trim((string) filter_input(INPUT_GET, $name));
}

$filters = [
    'job_ref' => strtoupper(get_param('job_ref')),
    'first_name' => get_param('first_name'),
    'last_name' => get_param('last_name'),
];

// Only filled-in filters go into WHERE; the column names come from $filters, not the user.
$where = $params = [];
foreach ($filters as $col => $value) {
    if ($value !== '') {
        $where[] = "$col = ?";
        $params[] = $value;
    }
}
$sql = 'SELECT * FROM eoi' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY EOInumber';
$eois = mysqli_fetch_all(mysqli_execute_query($conn, $sql, $params), MYSQLI_ASSOC);

// Address, suburb, email and other skills are stored escaped; false stops escaping them twice.
$show = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8', false);

$page_title = 'HR Manager Dashboard';
$page_description = 'Manage expressions of interest for SwinEduTech jobs.';
$page_keywords = 'SwinEduTech, HR, manage, EOI';
$page_author = 'Nguyen Truong Minh Thuy';
$body_id = 'manage-page';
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

    <form method="get" action="manage.php">
      <div class="form-group">
        <label for="job_ref">Job reference</label>
        <input type="text" id="job_ref" name="job_ref" value="<?= $esc($filters['job_ref']) ?>" maxlength="5">
      </div>
      <div class="form-group">
        <label for="first_name">First name</label>
        <input type="text" id="first_name" name="first_name" value="<?= $esc($filters['first_name']) ?>" maxlength="20">
      </div>
      <div class="form-group">
        <label for="last_name">Last name</label>
        <input type="text" id="last_name" name="last_name" value="<?= $esc($filters['last_name']) ?>" maxlength="20">
      </div>
      <button type="submit" class="btn">Show EOIs</button>
      <a href="manage.php">Show all</a>
    </form>

<?php if (!$eois): ?>
    <p>No EOIs found.</p>
<?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <caption>Expressions of interest (<?= count($eois) ?>)</caption>
        <thead>
          <tr>
            <th scope="col">EOI</th>
            <th scope="col">Job ref</th>
            <th scope="col">Name</th>
            <th scope="col">Date of birth</th>
            <th scope="col">Email</th>
            <th scope="col">Phone</th>
            <th scope="col">Address</th>
            <th scope="col">Skills</th>
            <th scope="col">Applied</th>
            <th scope="col">Status</th>
          </tr>
        </thead>
        <tbody>
<?php foreach ($eois as $eoi): ?>
          <tr>
            <th scope="row"><?= $eoi['EOInumber'] ?></th>
            <td><?= $show($eoi['job_ref']) ?></td>
            <td><?= $show($eoi['first_name'] . ' ' . $eoi['last_name']) ?></td>
            <td><?= date('d/m/Y', strtotime($eoi['dob'])) ?></td>
            <td><?= $show($eoi['email']) ?></td>
            <td><?= $show($eoi['phone']) ?></td>
            <td><?= $show("{$eoi['street_address']}, {$eoi['suburb']} {$eoi['state']} {$eoi['postcode']}") ?></td>
            <td><?= implode(', ', array_filter(SKILLS, fn($col) => $eoi[$col], ARRAY_FILTER_USE_KEY)) ?>
<?php if ((string) $eoi['other_skills'] !== ''): ?>
              <br>Other: <?= nl2br($show($eoi['other_skills'])) ?>
<?php endif; ?>
            </td>
            <td><?= date('d/m/Y', strtotime($eoi['created_at'])) ?></td>
            <td><?= $show($eoi['status']) ?></td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php endif; ?>
  </main>

<?php include 'footer.inc'; ?>
