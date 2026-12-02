<?php
// HR manager dashboard, logged-in users only. Author: Nguyen Truong Minh Thuy.
require_once 'auth.php';
require_once 'db_connect.php';

// Skill columns in the eoi table and how they are shown.
const SKILLS = [
    'skill_html_css' => 'HTML5 and CSS3', 'skill_javascript' => 'JavaScript',
    'skill_ui_ux' => 'UI/UX design', 'skill_python' => 'Python',
];
const STATUSES = ['New', 'Current', 'Final'];
const PER_PAGE = 10;
// Column names cannot be bound in a prepared query, so sorting only allows these.
const SORT_FIELDS = [
    'EOInumber' => 'EOI number', 'job_ref' => 'Job reference', 'first_name' => 'First name',
    'last_name' => 'Last name', 'status' => 'Status', 'created_at' => 'Date applied',
];

// A GET value as trimmed text. Missing values and arrays (?x[]=) become ''.
function get_param(string $name): string
{
    return trim((string) filter_input(INPUT_GET, $name));
}

function eoi_count(int $n): string
{
    return $n === 1 ? '1 EOI' : "$n EOIs";
}

// Every change is a POST with this token, so another site cannot send one for the user.
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = filter_input(INPUT_POST, 'action');
    if (!hash_equals($_SESSION['csrf'], (string) filter_input(INPUT_POST, 'csrf'))) {
        $_SESSION['flash'] = [false, 'The form expired. Please try again.'];
    } elseif ($action === 'delete') {
        $job_ref = strtoupper(trim((string) filter_input(INPUT_POST, 'job_ref')));
        if ($job_ref === '') {
            $_SESSION['flash'] = [false, 'Enter a job reference.'];
        } else {
            mysqli_execute_query($conn, 'DELETE FROM eoi WHERE job_ref = ?', [$job_ref]);
            $_SESSION['flash'] = [true, 'Deleted ' . eoi_count(mysqli_affected_rows($conn)) . " for job $job_ref."];
        }
    } elseif ($action === 'status') {
        $id = (int) filter_input(INPUT_POST, 'eoi', FILTER_VALIDATE_INT);
        $status = filter_input(INPUT_POST, 'status');
        if (!mysqli_execute_query($conn, 'SELECT 1 FROM eoi WHERE EOInumber = ?', [$id])->num_rows) {
            $_SESSION['flash'] = [false, 'That EOI no longer exists.'];
        } elseif (in_array($status, STATUSES, true)) {
            mysqli_execute_query($conn, 'UPDATE eoi SET status = ? WHERE EOInumber = ?', [$status, $id]);
            $_SESSION['flash'] = [true, "EOI $id is now $status."];
        } else {
            $_SESSION['flash'] = [false, 'Choose New, Current or Final.'];
        }
    }
    // Redirect so refreshing the page does not send the form again.
    // Built from the query string, not REQUEST_URI, so the redirect always stays on this page.
    header('Location: manage.php' . ($_SERVER['QUERY_STRING'] === '' ? '' : '?' . $_SERVER['QUERY_STRING']));
    exit;
}
// [success?, message] from the last POST, shown once.
[$flash_ok, $flash] = $_SESSION['flash'] ?? [true, ''];
unset($_SESSION['flash']);

// Step 1 of a delete (?delete=REF) only counts the rows; the POST above deletes them.
$delete_ref = strtoupper(get_param('delete'));
$delete_count = $delete_ref === '' ? 0
    : (int) mysqli_execute_query($conn, 'SELECT COUNT(*) FROM eoi WHERE job_ref = ?', [$delete_ref])->fetch_row()[0];

$status = get_param('status');
$filters = [
    'job_ref' => strtoupper(get_param('job_ref')),
    'first_name' => get_param('first_name'),
    'last_name' => get_param('last_name'),
    'status' => in_array($status, STATUSES, true) ? $status : '',
];

// Filled-in filters combine with AND; the column names come from $filters, not the user.
$where = $params = [];
foreach ($filters as $col => $value) {
    if ($value !== '') {
        $where[] = "$col = ?";
        $params[] = $value;
    }
}
$where_sql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$sort = get_param('sort');
$sort = isset(SORT_FIELDS[$sort]) ? $sort : 'EOInumber';
$dir = get_param('dir') === 'desc' ? 'desc' : 'asc';

$total = (int) mysqli_execute_query($conn, "SELECT COUNT(*) FROM eoi$where_sql", $params)->fetch_row()[0];
$pages = max(1, (int) ceil($total / PER_PAGE));
$page = min(max(1, (int) get_param('page')), $pages);
$offset = ($page - 1) * PER_PAGE; // an int, so safe to put in the SQL
$sql = "SELECT * FROM eoi$where_sql ORDER BY $sort $dir, EOInumber LIMIT " . PER_PAGE . " OFFSET $offset";
$eois = mysqli_fetch_all(mysqli_execute_query($conn, $sql, $params), MYSQLI_ASSOC);

// EOIs per status across the whole table.
$counts = array_fill_keys(STATUSES, 0);
foreach (mysqli_query($conn, 'SELECT status, COUNT(*) AS n FROM eoi GROUP BY status') as $row) {
    $counts[$row['status']] = $row['n'];
}

// Page links keep the current filters and sort.
$page_link = fn($n) => 'manage.php?' . http_build_query(array_filter($filters) + ['sort' => $sort, 'dir' => $dir, 'page' => $n]);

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
<?php if ($flash): ?>
    <p class="<?= $flash_ok ? 'form-success' : 'form-error' ?>" role="<?= $flash_ok ? 'status' : 'alert' ?>"><?= $esc($flash) ?></p>
<?php endif; ?>

    <section aria-labelledby="find-heading">
      <h2 id="find-heading">Find EOIs</h2>
      <form class="filter-form" method="get" action="manage.php">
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
        <div class="form-group">
          <label for="status">Status</label>
          <select id="status" name="status">
            <option value="">Any</option>
<?php foreach (STATUSES as $status): ?>
            <option<?= $status === $filters['status'] ? ' selected' : '' ?>><?= $status ?></option>
<?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="sort">Sort by</label>
          <select id="sort" name="sort">
<?php foreach (SORT_FIELDS as $col => $label): ?>
            <option value="<?= $col ?>"<?= $col === $sort ? ' selected' : '' ?>><?= $label ?></option>
<?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="dir">Order</label>
          <select id="dir" name="dir">
            <option value="asc">Ascending</option>
            <option value="desc"<?= $dir === 'desc' ? ' selected' : '' ?>>Descending</option>
          </select>
        </div>
        <div class="actions">
          <button type="submit" class="btn">Show EOIs</button>
          <a href="manage.php">Clear filters</a>
        </div>
      </form>
    </section>

    <section aria-labelledby="list-heading">
      <h2 id="list-heading">Expressions of interest</h2>
      <ul class="status-counts" aria-label="EOIs by status">
        <li>All: <?= array_sum($counts) ?></li>
<?php foreach ($counts as $status => $n): ?>
        <li><?= $status ?>: <?= $n ?></li>
<?php endforeach; ?>
      </ul>
<?php if (!$eois): ?>
      <p>No EOIs found.</p>
<?php else: ?>
      <p><?= eoi_count($total) ?>, sorted by <?= SORT_FIELDS[$sort] ?>, <?= $dir === 'asc' ? 'ascending' : 'descending' ?> (page <?= $page ?> of <?= $pages ?>).</p>
      <div class="table-wrap" tabindex="0" role="region" aria-labelledby="eoi-caption">
        <table class="data-table">
          <caption id="eoi-caption">EOI list</caption>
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
              <td>
                <form class="row-form" method="post">
                  <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                  <input type="hidden" name="action" value="status">
                  <input type="hidden" name="eoi" value="<?= $eoi['EOInumber'] ?>">
                  <select name="status" aria-label="Status of EOI <?= $eoi['EOInumber'] ?>">
<?php foreach (STATUSES as $status): ?>
                    <option<?= $status === $eoi['status'] ? ' selected' : '' ?>><?= $status ?></option>
<?php endforeach; ?>
                  </select>
                  <button type="submit" aria-label="Save status of EOI <?= $eoi['EOInumber'] ?>">Save</button>
                </form>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
<?php if ($pages > 1): ?>
      <nav class="pager" aria-label="EOI pages">
<?php if ($page > 1): ?>
        <a href="<?= $esc($page_link($page - 1)) ?>">Previous page</a>
<?php endif; ?>
        <span>Page <?= $page ?> of <?= $pages ?></span>
<?php if ($page < $pages): ?>
        <a href="<?= $esc($page_link($page + 1)) ?>">Next page</a>
<?php endif; ?>
      </nav>
<?php endif; ?>
<?php endif; ?>
    </section>

    <section aria-labelledby="delete-heading">
      <h2 id="delete-heading">Delete EOIs by job reference</h2>
<?php if ($delete_count > 0): ?>
      <p class="form-error" role="alert">Delete <?= eoi_count($delete_count) ?> for job <?= $esc($delete_ref) ?>? This cannot be undone.</p>
      <form class="actions" method="post" action="manage.php">
        <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="job_ref" value="<?= $esc($delete_ref) ?>">
        <button type="submit" class="btn">Yes, delete</button>
        <a href="manage.php">Cancel</a>
      </form>
<?php else: ?>
<?php if ($delete_ref !== ''): ?>
      <p class="form-error" role="alert">No EOIs found for job <?= $esc($delete_ref) ?>.</p>
<?php endif; ?>
      <form class="delete-form" method="get" action="manage.php#delete-heading">
        <div class="form-group">
          <label for="delete">Job reference to delete</label>
          <input type="text" id="delete" name="delete" maxlength="5" required>
        </div>
        <div class="actions">
          <button type="submit" class="btn">Delete EOIs</button>
        </div>
      </form>
<?php endif; ?>
    </section>
  </main>

<?php include 'footer.inc'; ?>
