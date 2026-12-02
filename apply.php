<?php
// Application page. Author: Nguyen Truong Minh Thuy. References: MDN Web Docs, W3C WAI
require_once 'session.php';
require_once 'db_connect.php';

$jobs = mysqli_fetch_all(mysqli_query($conn, 'SELECT job_ref, title FROM jobs ORDER BY job_ref'), MYSQLI_ASSOC);

// Answers from a failed submit (set by process_eoi.php), so the visitor does not retype them.
$old = $_SESSION['eoi_old'] ?? [];
unset($_SESSION['eoi_old']);

// "Apply now" on a job card links here with ?ref=. Only a ref that exists is used.
$ref = $_GET['ref'] ?? '';
if (!isset($old['job_ref']) && in_array($ref, array_column($jobs, 'job_ref'), true)) {
    $old['job_ref'] = $ref;
}

$val  = fn(string $key): string => htmlspecialchars($old[$key] ?? '', ENT_QUOTES, 'UTF-8');
$pick = fn(string $key, string $value): bool => in_array($value, (array) ($old[$key] ?? []), true);

$page_title = 'Apply Now';
$page_description = 'Apply for a web developer or designer role at SwinEduTech. All fields are required except other skills.';
$page_keywords = 'SwinEduTech, apply, job application, web developer, designer';
$page_author = 'Nguyen Truong Minh Thuy';
$body_id = 'apply-page';
$page_style = <<<'CSS'
    .privacy-note {
      margin: 0 0 var(--space-lg);
      padding: var(--space-md) var(--space-lg);
      background-color: #e4eaf6;
      border-radius: var(--radius);
      color: var(--ink);
      font-weight: 600;
    }
CSS;
include 'header.inc';
?>

  <main id="main-content">
    <h1>Job application form</h1>
    <p>Fields marked with <span class="req">*</span> are required. Find the reference number on the <a href="jobs.php">Job Descriptions</a> page.</p>

    <div class="apply-form-container">
      <!-- Application form: client-side validation disabled so server-side validation runs in process_eoi.php -->
      <form action="process_eoi.php" method="post" novalidate>

        <fieldset>
          <legend>The job</legend>
          <div class="form-group">
            <label for="job-ref">Job reference number <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="job-ref" name="job_ref" value="<?= $val('job_ref') ?>" aria-describedby="ref-hint" list="job-refs">
            <p class="hint" id="ref-hint">Exactly 5 letters or numbers matching a job on the Job Descriptions page, e.g. FE001</p>
            <datalist id="job-refs">
<?php foreach ($jobs as $job): ?>
              <option value="<?= $esc($job['job_ref']) ?>"><?= $esc($job['title']) ?></option>
<?php endforeach; ?>
            </datalist>
          </div>
        </fieldset>

        <fieldset>
          <legend>Personal details</legend>
          <div class="form-group">
            <label for="first-name">First name <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="first-name" name="first_name" value="<?= $val('first_name') ?>" aria-describedby="fname-hint" autocomplete="given-name">
            <p class="hint" id="fname-hint">Letters only, maximum 20 characters</p>
          </div>
          <div class="form-group">
            <label for="last-name">Last name <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="last-name" name="last_name" value="<?= $val('last_name') ?>" aria-describedby="lname-hint" autocomplete="family-name">
            <p class="hint" id="lname-hint">Letters only, maximum 20 characters</p>
          </div>
          <div class="form-group">
            <label for="dob">Date of birth <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="dob" name="dob" value="<?= $val('dob') ?>" aria-describedby="dob-hint" autocomplete="bday">
            <p class="hint" id="dob-hint">dd/mm/yyyy, real date, applicant aged 15 to 80</p>
          </div>
          <fieldset class="choices">
            <legend>Gender <span class="req" aria-hidden="true">*</span></legend>
<?php foreach (['female' => 'Female', 'male' => 'Male', 'other' => 'Other', 'not_say' => 'Prefer not to say'] as $value => $label): ?>
            <label><input type="radio" name="gender" value="<?= $value ?>"<?= $pick('gender', $value) ? ' checked' : '' ?>> <?= $label ?></label>
<?php endforeach; ?>
          </fieldset>
        </fieldset>

        <fieldset>
          <legend>Address</legend>
          <div class="form-group wide">
            <label for="street">Street address <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="street" name="street_address" value="<?= $val('street_address') ?>" aria-describedby="street-hint" autocomplete="address-line1">
            <p class="hint" id="street-hint">Maximum 40 characters</p>
          </div>
          <div class="form-group">
            <label for="suburb">Suburb / town <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="suburb" name="suburb" value="<?= $val('suburb') ?>" aria-describedby="suburb-hint" autocomplete="address-level2">
            <p class="hint" id="suburb-hint">Maximum 40 characters</p>
          </div>
          <div class="form-group">
            <label for="state">State <span class="req" aria-hidden="true">*</span></label>
            <select id="state" name="state" autocomplete="address-level1">
              <option value="">Please select</option>
<?php foreach (['VIC', 'NSW', 'QLD', 'NT', 'WA', 'SA', 'TAS', 'ACT'] as $state): ?>
              <option<?= $pick('state', $state) ? ' selected' : '' ?>><?= $state ?></option>
<?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="postcode">Postcode <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="postcode" name="postcode" value="<?= $val('postcode') ?>" aria-describedby="postcode-hint" inputmode="numeric" autocomplete="postal-code">
            <p class="hint" id="postcode-hint">4 digits matching state (VIC 3/8, NSW 1/2, QLD 4/9, NT 0, WA 6, SA 5, TAS 7, ACT 0/2)</p>
          </div>
        </fieldset>

        <fieldset>
          <legend>Contact</legend>
          <div class="form-group">
            <label for="email">Email <span class="req" aria-hidden="true">*</span></label>
            <input type="email" id="email" name="email" value="<?= $val('email') ?>" autocomplete="email">
          </div>
          <div class="form-group">
            <label for="phone">Phone number <span class="req" aria-hidden="true">*</span></label>
            <input type="tel" id="phone" name="phone" value="<?= $val('phone') ?>" aria-describedby="phone-hint" autocomplete="tel">
            <p class="hint" id="phone-hint">8 to 12 digits, no spaces</p>
          </div>
        </fieldset>

        <fieldset>
          <legend>Skills</legend>
          <fieldset class="choices" aria-describedby="skills-hint">
            <legend>Select your skills <span class="req" aria-hidden="true">*</span></legend>
            <p class="hint" id="skills-hint">HTML5 and CSS3 must be ticked. Tick any other skills you have.</p>
<?php foreach (['html_css' => 'HTML5 and CSS3 (required for all roles)', 'javascript' => 'JavaScript', 'ui_ux' => 'UI/UX design', 'python' => 'Python'] as $value => $label): ?>
            <label><input type="checkbox" name="skills[]" value="<?= $value ?>"<?= $pick('skills', $value) ? ' checked' : '' ?>> <?= $label ?></label>
<?php endforeach; ?>
          </fieldset>
          <div class="form-group wide">
            <!-- Inline CSS -->
            <label for="other-skills">Other skills <span style="font-weight: 400; color: #4f5878;">(optional)</span></label>
            <textarea id="other-skills" name="other_skills" aria-describedby="other-skills-hint" rows="4"><?= $val('other_skills') ?></textarea>
            <p class="hint" id="other-skills-hint">Optional, maximum 500 characters</p>
          </div>
        </fieldset>

        <p class="privacy-note"><strong>Your privacy:</strong> we store your application in the SwinEduTech recruitment database. Only our HR managers can see it, after logging in. We use it only to assess this application, do not share it outside our hiring team, and handle it under the Australian Privacy Principles.</p>

        <button type="submit" class="btn">Submit application</button>
      </form>
    </div>
  </main>

<?php include 'footer.inc'; ?>