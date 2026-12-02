<?php
// About page. Author: Nguyen Dang Vinh. References: MDN Web Docs, W3C WAI
$page_title = 'About Us';
$page_description = 'Meet group HCM_ThursdayMorning_09, the two Swinburne students who built the SwinEduTech recruitment website for COS10026 Web Technology Project.';
$page_keywords = 'SwinEduTech, HCM_ThursdayMorning_09, about, team, COS10026, Swinburne';
$page_author = 'Nguyen Dang Vinh';
$body_id = 'about-page';
$page_style = <<<'CSS'
    .members dd ul {
      padding-left: var(--space-md);
      margin: var(--space-sm) 0 0;
    }
    .members h3 {
      margin: var(--space-md) 0 0;
      font-size: var(--text-base);
    }
CSS;
require_once 'job_render.inc'; // h()
require_once 'db_connect.php';

$members = mysqli_fetch_all(mysqli_query($conn,
    'SELECT m.*, f.dream_job, f.snack, f.snack_english, f.hometown
     FROM members m LEFT JOIN fun_facts f USING (member_id)
     ORDER BY m.sort_order'), MYSQLI_ASSOC);

// $contrib[member_id][part] = list of descriptions
$contrib = [];
foreach (mysqli_query($conn, 'SELECT member_id, part, description FROM contributions ORDER BY part, sort_order') as $r) {
    $contrib[$r['member_id']][$r['part']][] = $r['description'];
}

include 'header.inc';
?>

  <main id="main-content">
    <h1>About our team</h1>
    <p class="lead">We are group HCM_ThursdayMorning_09, two students who built the SwinEduTech recruitment website.</p>

    <!-- Group details (nested list) -->
    <section class="group-info" aria-labelledby="group-heading">
      <h2 id="group-heading">Group details</h2>
      <ul>
        <!-- Inline CSS -->
        <li>Group name: <strong style="color: #b83227; font-family: var(--font-mono); letter-spacing: 1px; overflow-wrap: anywhere;">HCM_ThursdayMorning_09</strong></li>
        <li>Class: COS10026.3
          <ul>
            <li>Day: Thursday</li>
            <li>Time: 7:00 AM to 10:00 AM</li>
          </ul>
        </li>
        <li>Unit: COS10026 - Web Technology Project</li>
        <li>Industry: G04 Educational Technology (EdTech)</li>
      </ul>
    </section>

    <section aria-labelledby="members-heading">
      <h2 id="members-heading">Members and contributions</h2>
      <!-- Members (definition list) -->
      <dl class="members">
<?php foreach ($members as $m): ?>
        <div class="member">
          <dt><?= h($m['full_name']) ?> <span class="student-id"><?= h($m['student_id']) ?></span></dt>
          <dd>
<?php $parts = $contrib[$m['member_id']] ?? []; ?>
<?php foreach ($parts as $part => $items): ?>
            <h3>Part <?= $part ?></h3>
            <ul>
<?php foreach ($items as $item): ?>
              <li><?= h($item) ?></li>
<?php endforeach; ?>
            </ul>
<?php endforeach; ?>
<?php if (!$parts): ?>
            <p>No contributions yet.</p>
<?php endif; ?>
          </dd>
          <dd>
            <blockquote lang="vi">
              <p><?= h($m['quote_vi']) ?></p>
            </blockquote>
            <p class="translation">English: <?= h($m['quote_translation']) ?></p>
          </dd>
        </div>
<?php endforeach; ?>
      </dl>
    </section>

    <!-- Group photo -->
    <figure class="group-photo">
      <img src="images/group-photo.jpg" alt="Illustration of Nguyen Dang Vinh and Nguyen Truong Minh Thuy working on laptops at the same desk" width="640" height="431" loading="lazy">
      <figcaption>Group HCM_ThursdayMorning_09</figcaption>
    </figure>

    <!-- Fun facts table -->
    <section aria-labelledby="facts-heading">
      <h2 id="facts-heading">Fun facts</h2>
      <div class="table-wrap" tabindex="0" role="region" aria-label="Fun facts table">
        <table class="data-table">
          <caption>Fun facts about our team</caption>
          <thead>
            <tr>
              <th scope="col">Name</th>
              <th scope="col">Dream job</th>
              <th scope="col">Coding snack</th>
              <th scope="col">Hometown</th>
            </tr>
          </thead>
          <tbody>
<?php foreach ($members as $m): if ($m['dream_job'] === null) continue; ?>
            <tr>
              <th scope="row"><?= h($m['full_name']) ?></th>
              <td><?= h($m['dream_job']) ?></td>
              <td><span lang="vi"><?= h($m['snack']) ?></span> (<?= h($m['snack_english']) ?>)</td>
              <td><?= h($m['hometown']) ?></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Acknowledgement of Country -->
    <section class="country" aria-labelledby="country-heading">
      <h2 id="country-heading">Acknowledgement of Country</h2>
      <p>Every page of this site ends with an Acknowledgement of Country to the Wurundjeri People of the Kulin Nation, the Traditional Owners of the land where Swinburne’s Melbourne campuses and our Melbourne office stand. We also pay our respect to all Aboriginal and Torres Strait Islander peoples who use our learning tools.</p>
      <p>An acknowledgement only means something if it changes what we do, so on this site it also shows up in two practical ways:</p>
      <ul>
        <li>The job descriptions page invites Aboriginal and Torres Strait Islander peoples to apply and offers a culturally safe contact person during hiring.</li>
        <li>Our product goal is learning tools that work for every learner, including First Nations students in regional and remote communities with slow internet.</li>
      </ul>
      <p>As Swinburne students we can also point applicants to the Moondani Toombadool Centre, Swinburne’s Aboriginal centre, whose Indigenous Student Service supports Indigenous students on campus, online and in the community.</p>
    </section>
  </main>

  <!-- Footer section -->

<?php include 'footer.inc'; ?>
