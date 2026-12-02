<?php
// Checks the apply form and saves the EOI. Author: Nguyen Truong Minh Thuy.
require_once 'session.php';

// First digit(s) a postcode may start with in each state.
const POSTCODE_DIGITS = [
    'VIC' => '38', 'NSW' => '12', 'QLD' => '49', 'NT' => '0',
    'WA'  => '6',  'SA'  => '5',  'TAS' => '7',  'ACT' => '02',
];

// Stored text is HTML-escaped.
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Trimmed form values. Arrays only come from tampered requests, so they count as empty.
function read_form(): array
{
    $in = [];
    foreach (['job_ref', 'first_name', 'last_name', 'dob', 'gender', 'street_address',
              'suburb', 'state', 'postcode', 'email', 'phone', 'other_skills'] as $key) {
        $value = $_POST[$key] ?? '';
        // trim last, so no trailing newline is left for a regex $ to let through.
        $in[$key] = is_string($value) ? trim(stripslashes($value)) : '';
    }
    $in['job_ref'] = strtoupper($in['job_ref']);
    $in['skills'] = is_array($_POST['skills'] ?? null) ? $_POST['skills'] : [];
    return $in;
}

// dd/mm/yyyy, a real date, age 15-80. Returns Y-m-d for MySQL, or null.
function parse_dob(string $dob): ?string
{
    if (!preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $dob, $m) || !checkdate($m[2], $m[1], $m[3])) {
        return null;
    }
    $date  = new DateTimeImmutable("$m[3]-$m[2]-$m[1]");
    $today = new DateTimeImmutable('today');
    $age   = $date->diff($today)->y;
    return $date <= $today && $age >= 15 && $age <= 80 ? $date->format('Y-m-d') : null;
}

function job_exists(mysqli $conn, string $job_ref): bool
{
    $stmt = mysqli_prepare($conn, 'SELECT 1 FROM jobs WHERE job_ref = ?');
    mysqli_stmt_bind_param($stmt, 's', $job_ref);
    mysqli_stmt_execute($stmt);
    return mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
}

// Every problem with the form, so the visitor sees them all at once.
function validate(mysqli $conn, array $in): array
{
    $errors = [];

    if (!preg_match('/^[A-Za-z0-9]{5}$/', $in['job_ref'])) {
        $errors[] = 'Enter a job reference number of exactly 5 letters or digits.';
    } elseif (!job_exists($conn, $in['job_ref'])) {
        $errors[] = "Job reference number {$in['job_ref']} does not match any job.";
    }

    foreach (['first_name' => 'first name', 'last_name' => 'last name'] as $key => $label) {
        if (!preg_match('/^[A-Za-z]{1,20}$/', $in[$key])) {
            $errors[] = "Enter a $label using letters only, up to 20 characters.";
        }
    }

    if (parse_dob($in['dob']) === null) {
        $errors[] = 'Enter a date of birth as dd/mm/yyyy. You must be 15 to 80 years old.';
    }

    if (!in_array($in['gender'], ['female', 'male', 'other', 'not_say'], true)) {
        $errors[] = 'Select a gender.';
    }

    foreach (['street_address' => 'street address', 'suburb' => 'suburb / town'] as $key => $label) {
        $length = mb_strlen($in[$key]);
        if ($length < 1 || $length > 40) {
            $errors[] = "Enter a $label of up to 40 characters.";
        }
    }

    $digits = POSTCODE_DIGITS[$in['state']] ?? null;
    if ($digits === null) {
        $errors[] = 'Select a state.';
    }
    if (!preg_match('/^\d{4}$/', $in['postcode'])) {
        $errors[] = 'Enter a postcode of 4 digits.';
    } elseif ($digits !== null && !str_contains($digits, $in['postcode'][0])) {
        $errors[] = "Postcode {$in['postcode']} is not in {$in['state']}.";
    }

    // The escaped email must fit the VARCHAR(255) column.
    if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL) || strlen(e($in['email'])) > 255) {
        $errors[] = 'Enter a valid email address.';
    }

    if (!preg_match('/^\d{8,12}$/', $in['phone'])) {
        $errors[] = 'Enter a phone number of 8 to 12 digits, no spaces.';
    }

    if (!in_array('html_css', $in['skills'], true)) {
        $errors[] = 'Tick HTML5 and CSS3. It is required for all roles.';
    }

    if (mb_strlen($in['other_skills']) > 500) {
        $errors[] = 'Keep other skills to 500 characters or fewer.';
    }

    return $errors;
}

// Creates the eoi table if missing (same columns as project2.sql), saves the EOI, returns its EOInumber.
function save_eoi(mysqli $conn, array $in): int
{
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS eoi (
        EOInumber INT UNSIGNED NOT NULL AUTO_INCREMENT,
        job_ref CHAR(5) NOT NULL,
        first_name VARCHAR(20) NOT NULL,
        last_name VARCHAR(20) NOT NULL,
        dob DATE NOT NULL,
        gender ENUM('female','male','other','not_say') NOT NULL,
        street_address VARCHAR(255) NOT NULL,
        suburb VARCHAR(255) NOT NULL,
        state ENUM('VIC','NSW','QLD','NT','WA','SA','TAS','ACT') NOT NULL,
        postcode CHAR(4) NOT NULL,
        email VARCHAR(255) NOT NULL,
        phone VARCHAR(12) NOT NULL,
        skill_html_css TINYINT(1) NOT NULL DEFAULT 0,
        skill_javascript TINYINT(1) NOT NULL DEFAULT 0,
        skill_ui_ux TINYINT(1) NOT NULL DEFAULT 0,
        skill_python TINYINT(1) NOT NULL DEFAULT 0,
        other_skills TEXT NULL,
        status ENUM('New','Current','Final') NOT NULL DEFAULT 'New',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (EOInumber),
        KEY idx_eoi_job_ref (job_ref),
        KEY idx_eoi_name (last_name, first_name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // The prepared statement blocks SQL injection.
    $skill = fn(string $name): int => (int) in_array($name, $in['skills'], true);

    $stmt = mysqli_prepare($conn, "INSERT INTO eoi (job_ref, first_name, last_name, dob, gender,
        street_address, suburb, state, postcode, email, phone,
        skill_html_css, skill_javascript, skill_ui_ux, skill_python, other_skills, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'New')");
    mysqli_stmt_execute($stmt, [
        e($in['job_ref']), e($in['first_name']), e($in['last_name']), parse_dob($in['dob']), e($in['gender']),
        e($in['street_address']), e($in['suburb']), e($in['state']), e($in['postcode']), e($in['email']), e($in['phone']),
        $skill('html_css'), $skill('javascript'), $skill('ui_ux'), $skill('python'), e($in['other_skills']),
    ]);
    return mysqli_insert_id($conn);
}

// Set just before the redirect below, read once on the GET that follows.
$done = $_SESSION['eoi_done'] ?? null;
unset($_SESSION['eoi_done']);

$is_submit = $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['job_ref']);
if (!$is_submit && !$done) {
    header('Location: apply.php');
    exit;
}

$errors = [];
if ($is_submit) {
    require_once 'db_connect.php';
    $in = read_form();
    $errors = validate($conn, $in);
    if (!$errors) {
        $_SESSION['eoi_done'] = ['number' => save_eoi($conn, $in), 'name' => "{$in['first_name']} {$in['last_name']}"];
        // Redirect so a page refresh cannot save the same EOI twice.
        header('Location: process_eoi.php', true, 303);
        exit;
    }
    $_SESSION['eoi_old'] = $in; // apply.php refills the form with these
}

$page_title = $errors ? 'Application Error' : 'Application Submitted';
$page_description = 'Expression of Interest submission result for SwinEduTech.';
$page_keywords = 'SwinEduTech, EOI, application status';
$page_author = 'Nguyen Truong Minh Thuy';
$body_id = 'process-eoi-page';
include 'header.inc';
?>

  <main id="main-content">
<?php if ($errors): ?>
    <h1>Application Not Submitted</h1>
    <h2>Please review and fix the following issues:</h2>
    <p>We found <?= count($errors) ?> issue(s) with your submission. Your answers are kept on the form.</p>
    <ul>
<?php foreach ($errors as $error): ?>
      <li><?= $esc($error) ?></li>
<?php endforeach; ?>
    </ul>
    <p><a class="btn" href="apply.php">Back to application form</a></p>
<?php else: ?>
    <h1>Application received</h1>
    <p>Thank you, <strong><?= $esc($done['name']) ?></strong>. Your EOInumber is <strong>#<?= (int) $done['number'] ?></strong> (Status: <strong>New</strong>).</p>
    <p><a class="btn" href="apply.php">Submit another application</a></p>
<?php endif; ?>
  </main>

<?php include 'footer.inc'; ?>
