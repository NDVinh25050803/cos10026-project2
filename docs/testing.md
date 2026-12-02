# Validation & Security Test Plan (`process_eoi.php`)

Base input for each case: a valid form (`FE001`, `Anna Tran`, `15/05/2000`, female, `12 Main St`, `Hawthorn`, `VIC 3122`, `anna@example.com`, `0412345678`, HTML5 & CSS3 ticked). Each case changes only the field shown.

## Valid and empty

| ID | Test Case | Input | Expected | Actual |
| :--- | :--- | :--- | :--- | :--- |
| TC-01 | Valid application | Base input | Row saved with status `New`, page shows "Your EOInumber is #N" | Pass |
| TC-02 | Empty form | Every field blank | Error page lists all 12 problems, link back to `apply.php` | Pass |
| TC-03 | Answers kept | Any failed submit, then "Back to application form" | Form is refilled with what was typed (text, gender, state, skills) | Pass |
| TC-04 | Refresh after success | Press F5 on the success page | No second row; redirected to `apply.php` | Pass |

## Each rule broken

| ID | Test Case | Input | Expected | Actual |
| :--- | :--- | :--- | :--- | :--- |
| TC-05 | Job ref wrong format | `FE01` | "exactly 5 letters or digits" | Pass |
| TC-06 | Job ref not in `jobs` | `ZZ999` | "does not match any job" | Pass |
| TC-07 | Name not letters | `O'Brien` | "letters only, up to 20 characters" | Pass |
| TC-08 | Name too long | 21 letters | Same name error | Pass |
| TC-09 | DOB wrong format | `2000-05-15` | DOB error | Pass |
| TC-10 | DOB not a real date | `31/02/2000` | DOB error | Pass |
| TC-11 | Too young / too old / future | Age 12, age 81, `01/01/2030` | DOB error | Pass |
| TC-12 | Gender tampered | `gender=x` | "Select a gender." | Pass |
| TC-13 | Address / suburb too long | 41 characters | "up to 40 characters" | Pass |
| TC-14 | State tampered | `state=XX` | "Select a state." | Pass |
| TC-15 | Postcode not 4 digits | `31A2` | "postcode of 4 digits" | Pass |
| TC-16 | Postcode wrong state | `VIC 2000`, `NSW 6000`, `NSW 7000`, `ACT 3000` | "Postcode N is not in STATE" | Pass |
| TC-17 | Postcode right state | `NSW 1000/2000/2600`, `ACT 0200/2000`, `NT 0800`, `QLD 9000`, `VIC 8000` | Accepted | Pass |
| TC-18 | Bad email | `user@` | "valid email address" | Pass |
| TC-19 | Phone wrong length | 7 digits, 13 digits | "8 to 12 digits" | Pass |
| TC-20 | HTML/CSS not ticked | Only Python ticked | "Tick HTML5 and CSS3" | Pass |
| TC-21 | Other skills too long | 501 characters | "500 characters or fewer" | Pass |

## Security

| ID | Test Case | Input | Expected | Actual |
| :--- | :--- | :--- | :--- | :--- |
| TC-22 | SQL injection in a free-text field | Street address `1'); DROP TABLE eoi;--` | Saved as plain text, `eoi` table still there | Pass, stored as `1&#039;); DROP TABLE eoi;--` |
| TC-23 | XSS in a free-text field | Other skills `<script>alert(1)</script>` | Stored escaped, no alert anywhere | Pass, stored as `&lt;script&gt;...` |
| TC-24 | Apostrophe kept | Street address `12 O'Connell St` | Saved, shown as typed (not `&#039;`) | Pass |
| TC-25 | Tampered arrays | `job_ref[]=x`, `first_name[]=a` | Normal error page, no PHP error | Pass |
| TC-26 | Direct GET | Open `/project2/process_eoi.php` | Redirect to `apply.php` | Pass |
| TC-27 | `eoi` table missing | `DROP TABLE eoi`, then submit base input | Table recreated with the columns in `project2.sql`, row saved | Pass |
| TC-32 | Lower-case job ref | `fe001` | Saved as `FE001` | Pass |
| TC-33 | Newline hidden before a backslash | `first_name=Anna%0A%5C`, same on postcode and phone | Saved without the newline (`Anna`, `3122`, `0412345678`) | Pass |
| TC-34 | Email too long once escaped | 50 apostrophes + `@example.com` | "Enter a valid email address." (escaped value would not fit `VARCHAR(255)`) | Pass |

## Job reference list (`apply.php`)

| ID | Test Case | Input | Expected | Actual |
| :--- | :--- | :--- | :--- | :--- |
| TC-28 | Suggestions come from `jobs` | Add a row to `jobs`, open `apply.php` | New ref shows in the job reference suggestions | Pass |
| TC-29 | Apply from a job card | Click "Apply now" on `FS002` (`apply.php?ref=FS002`) | Job reference field shows `FS002` | Pass |
| TC-30 | Bad `?ref=` | `?ref=ZZ999`, `?ref=fe001`, `?ref[]=FE001`, `?ref=<script>` | Field stays empty, no error | Pass |
| TC-31 | Typed value beats `?ref=` | Failed submit with `UX003`, then open `apply.php?ref=FS002` | Field shows `UX003` | Pass |

## Manage page (`manage.php`, logged in as `admin`)

| ID | Test Case | Input | Expected | Actual |
| :--- | :--- | :--- | :--- | :--- |
| TC-35 | List all EOIs | Open `manage.php` with 4 EOIs saved | Table with caption, column headers and one row per EOI | Pass |
| TC-36 | No EOIs | Empty `eoi` table | "No EOIs found." instead of the table | Pass |
| TC-37 | Stored text shown as typed | EOI with street `12 O'Connell St`, other skills `<script>alert(1)</script>` | Shown as typed, not `&#039;`, no alert | Pass |
| TC-38 | Filter by job reference | `?job_ref=FE001`, `?job_ref=fe001` | Only the 2 `FE001` rows | Pass |
| TC-39 | Job reference with no EOIs | `?job_ref=ZZ999` | "No EOIs found." | Pass |
| TC-40 | Tampered job reference | `?job_ref=' OR 1=1-- `, `?job_ref[]=x` | No rows for the first (bound as text), all rows for the array (ignored), no PHP error | Pass |
| TC-41 | Filter by first name | `?first_name=Anna` | EOIs 1 and 3 | Pass |
| TC-42 | Filter by last name, any case | `?last_name=tran` | EOIs 1 and 4 | Pass |
| TC-43 | Both names | `?first_name=Anna&last_name=Tran` | Only EOI 1 | Pass |
| TC-44 | Delete asks first | Delete form with `zz001` (2 EOIs) | "Delete 2 EOIs for job ZZ001?" with Yes and Cancel; nothing deleted yet | Pass |
| TC-45 | Delete a job with no EOIs | `QQ999` | "No EOIs found for job QQ999." | Pass |
| TC-46 | Confirm delete | Click "Yes, delete" | Redirect, "Deleted 2 EOIs for job ZZ001." shown once, rows gone | Pass |
| TC-47 | Delete without a valid token | POST with `csrf=bad`, `csrf[]=x`, or a GET with the same fields | Nothing deleted, "The form expired" for the POSTs | Pass |
| TC-48 | Change status | EOI 1: pick `Final`, Save (while filtered by `FE001`) | Back on the same filtered list, "EOI 1 is now Final.", row saved | Pass |
| TC-49 | Tampered status | `status=Hired`, `status[]=New` | "Choose New, Current or Final.", row unchanged | Pass |
| TC-50 | Status change without a valid token | `csrf=x` | Row unchanged | Pass |
| TC-51 | Sort by a field | `?sort=last_name`, then `&dir=desc` | Lee, Nguyen, Tran, Tran; then the reverse; caption names the sort | Pass |
| TC-52 | Sort and filter together | `?first_name=Anna&sort=first_name&dir=desc` | Only Annas, sorted | Pass |
| TC-53 | Tampered sort | `?sort=password_hash`, `?sort=EOInumber;DROP TABLE eoi`, `?sort[]=x` | Falls back to EOI number, ascending; no SQL error | Pass |
| TC-54 | Counts per status | 25 EOIs: 2 New, 22 Current, 1 Final | Pills "All: 25", "New: 2", "Current: 22", "Final: 1" | Pass |
| TC-55 | Filter by status | `?status=Final`; `?status=Hired` | Only the Final EOI; the bad value is ignored (all EOIs) | Pass |
| TC-56 | 10 rows per page | 21 `PG001` EOIs, pages 1 and 3 | 10 rows, then 1 row; Previous/Next links keep the filters and sort | Pass |
| TC-57 | Bad page number | `page=99`, `page=-1`, `page[]=2` | Last page, first page, first page | Pass |
| TC-58 | All filters together | `?status=Current&first_name=Page&sort=last_name&dir=desc&page=2` | Filters combine with AND, sorted, page 2 of 3 | Pass |
| TC-59 | Messages | Change a status; send a bad token | Green "EOI 2 is now Final." (`role="status"`); red "The form expired" (`role="alert"`) | Pass |
| TC-60 | Phone width | 375 px wide | Form fields stack in one column, the table scrolls sideways inside its box, the page itself does not | Pass |
| TC-61 | Keyboard only | Tab through the page | Every field has a label, the table box takes focus so it can scroll with arrow keys, each Save button names its EOI | Pass |
| TC-62 | Status for an EOI that does not exist | POST `eoi=99999`, `eoi=-5`, `eoi=1 OR 1=1` | "That EOI no longer exists.", nothing changed | Pass |
| TC-63 | Delete with an empty job reference | POST `action=delete&job_ref=` | "Enter a job reference.", nothing deleted | Pass |
| TC-64 | Redirect stays on the page | Open `//project2/manage.php`, click Save | Lands on `manage.php` on the same host | Pass |

## About page (`about.php`)

| ID | Test Case | Input | Expected | Actual |
| :--- | :--- | :--- | :--- | :--- |
| TC-65 | Data from the database | Open `about.php` after importing `project2.sql` | Both members, their contributions, quotes and fun facts match the tables | Pass |
| TC-66 | Part 2 rows | Add a `contributions` row with `part = 2` | A "Part 2" list shows under that member, after Part 1 | Pass |
| TC-67 | HTML in the data | A contribution of `<script>alert(1)</script>` | Shown as text, no script runs | Pass |
| TC-68 | Group name | Search the page for "DVMT" | Not found; the page uses HCM_ThursdayMorning_09 | Pass |
| TC-69 | Member with no contributions | Add a `members` row with no `contributions` rows | Card shows "No contributions yet." | Pass |

## Security, privacy and accessibility (E9)

| ID | Test Case | Input | Expected | Actual |
| :--- | :--- | :--- | :--- | :--- |
| TC-70 | Hidden files | Open `header.inc`, `project2.sql`, `README.md`, `.git/config`, `.github/CODEOWNERS` | 403 for the first three, 404 for the git files | Pass |
| TC-71 | PHP errors hidden | A page that reads an undefined variable | Page shows no warning; the warning is in the PHP error log | Pass |
| TC-72 | Login without a valid token | POST `username=admin&password=admin` with no `csrf`, then `csrf[]=x` | "The form expired. Please try again.", not logged in | Pass |
| TC-73 | Login with the token | Fill the form in the browser | Logged in, lands on `manage.php` | Pass |
| TC-74 | Add a manager without a valid token | POST to `register.php` with `csrf=nope` | "The form expired", no user added | Pass |
| TC-75 | Idle 14 min 59 s | Set `last_activity` to 899 s ago, open `manage.php` | Page opens, timer restarts | Pass |
| TC-76 | Idle over 15 min | Set `last_activity` to 901 s ago, open `manage.php` | Sent to `login.php?timeout=1` with "You were logged out after 15 minutes...", the next visit also needs a login | Pass |
| TC-77 | Privacy note | Open `apply.php` | Note says the data is kept in the recruitment database and only logged-in HR managers see it | Pass |
| TC-78 | Personal data needs a login | Open `manage.php` and `register.php` logged out | Both redirect to `login.php`; no other page shows EOI data | Pass |
| TC-79 | Sample data is fictional | Check the EOIs in `project2.sql` and the test EOIs | Made-up names, `example.com` emails | Pass |
| TC-80 | SQL audit | Read every query in `*.php` and `*.inc` | Every query with user input is prepared (`mysqli_prepare` or `mysqli_execute_query`); the rest are fixed SQL; column names come only from `JOB_FILTERS`, `SORT_FIELDS` or `$filters` keys | Pass |
| TC-81 | SQL injection on search, login and manage | `keyword=' OR 1=1 -- `, `location=x' OR '1'='1`, `username=admin'-- `, `last_name=x' OR '1'='1`, `sort=EOInumber;DROP TABLE eoi` | No match / "Invalid username or password." / "No EOIs found." / falls back to EOI number; all tables unchanged | Pass |
| TC-82 | Output audit | Read every `<?=` in `*.php` and `*.inc` | Text from users or the database goes through `$esc`, `h`, `$val` or `$show`; the rest are constants, numbers from INT columns or the hex CSRF token | Pass |
| TC-83 | XSS in search, login and manage | `"><script>alert(1)</script>` as keyword, username, manage filter, suburb and other skills | Shown as text on every page, stored values not escaped twice, no alert | Pass |
| TC-84 | axe (WCAG 2.2 AA + best practice) | axe-core 4.10 on `login.php` (with error), `process_eoi.php` (error and success), `search.php` (results and none), `manage.php` (list and both delete steps), `register.php` | 0 violations on every page | Pass |
| TC-85 | Keyboard on the new pages | Tab from the top of `manage.php`, `login.php`, `register.php` | Skip link first and jumps to `main`; focus ring always visible; order follows the page; every control has a label | Pass |
| TC-86 | Log out and new login token | POST `logout.php` with no `csrf`; then log in | Still logged in; the Log out button works; the token changes at each login | Pass |
| TC-87 | Reflow at 320 px | Open `about.php`, `jobs.php`, `manage.php`, `register.php`, `login.php` 320 px wide | No sideways scroll; the group name wraps; contrast of all text 4.5:1 or more | Pass |

## Final checks (E10)

| ID | Test Case | Input | Expected | Actual |
| :--- | :--- | :--- | :--- | :--- |
| TC-88 | Import into an empty server | `DROP DATABASE hcm_thursdaymorning_09`, then import `project2.sql` | Database and all 9 tables created; 3 jobs, 8 EOIs, 1 user, 2 members; Vietnamese text shows correctly | Pass |
| TC-89 | Import again | Import `project2.sql` a second time | No error; data back to the seed | Pass |
| TC-90 | SQL file hidden | Open `/project2/project2.sql` | 403 | Pass |
| TC-91 | Broken links | Script opens every page (logged in and out), follows each `href`, `src` and `action`, and checks `#anchors` | Every local link 200, every anchor exists, every external link 200 (the two `preconnect` font hosts are not links) | Pass |
| TC-92 | No `.html` links, no old group name | Same script, plus search the code for `.html` and `DVMT` | None found (only TC-68 mentions DVMT) | Pass |
| TC-93 | W3C HTML | Rendered HTML of every page sent to the Nu validator: `index`, `jobs`, `apply` (empty and refilled), `about`, `search` (results and none), `login` (with and without error), `process_eoi` (error and success), `manage` (list, delete step, no results), `register` | 0 errors, 0 warnings on all 15 | Pass |
| TC-94 | W3C CSS | `styles/style.css` in the Jigsaw validator (CSS level 3 + SVG) | 0 errors | Pass |
| TC-95 | Code quality | Read every file | Each file starts with a header comment and author; no debug output, TODOs, unused files, CSS classes or images | Pass |
| TC-96 | Clean install, end to end | Unzip the submission into a new folder under `htdocs`, drop the database, import `project2.sql` from the zip, open `index.php` | Home loads; Apply now on UX003 fills the reference; EOI saved as #9; `admin` logs in and sees 9 EOIs with the sample rows shown unescaped (`12 O'Connell St`); filter UX003 + sort last name descending; status change; delete UX003 (4 EOIs); add a manager, log out, log in as the new manager; search with a location filter; About page shows Vietnamese text | Pass |
| TC-97 | Submission zip | Open `HCM_ThursdayMorning_09_part2.zip` | `project2/` at the root with `project2.sql`; no `.git` or `.github` | Pass |
