# COS10026 Project 2 - SwinEduTech (Group HCM_ThursdayMorning_09)

Our COS10026 website, built on the Part 1 pages with PHP and MySQL.

## Folders

```
project2/
├── index.php, jobs.php, apply.php, about.php
├── search.php       job search results (?keyword=, plus location, work_type, team)
├── process_eoi.php  checks the apply form and saves the EOI
├── login.php        HR login
├── logout.php       ends the HR session
├── manage.php       HR page, login required: list, filter, sort and delete EOIs, change status
├── register.php     a logged-in manager adds another manager
├── session.php      starts the session with safe cookie settings
├── auth.php         sends users who are not logged in to login.php
├── header.inc, nav.inc, footer.inc   shared page parts
├── job_render.inc   job card HTML for jobs.php and search.php
├── settings.php     database settings
├── db_connect.php   opens the database connection
├── project2.sql     creates the database, every table and the seed data
├── docs/            database design and the test plan
├── .htaccess        stops the browser from opening .inc, .sql and .md files
├── images/          page images, logo, icons
└── styles/
    ├── style.css    all the CSS
    └── images/      images that style.css loads with url()
```

## Run the site

You need XAMPP with PHP 8.2 or newer and MySQL/MariaDB. `manage.php` calls `mysqli_execute_query()`, which older PHP versions do not have.

1. Clone the repo into `C:\xampp\htdocs\project2`. If you keep it somewhere else, link it in instead (PowerShell):
   `New-Item -ItemType Junction -Path C:\xampp\htdocs\project2 -Target <your-clone-folder>`
2. Start Apache and MySQL in the XAMPP Control Panel.
3. Go to `http://localhost/project2/index.php`.

## Database

- User: `root`, empty password (the XAMPP default)
- Database: `hcm_thursdaymorning_09`

Import `project2.sql` once. It creates the database, every table and the seed data (3 jobs, 8 sample EOIs, the About page rows). In phpMyAdmin (`http://localhost/phpmyadmin`), open **Import** with no database selected and pick the file. Or run this in **Command Prompt** (not PowerShell) from the project folder:

```
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < project2.sql
```

Importing it again drops and recreates every table, so all data goes back to the seed. The HR login is `admin` / `admin`.

### Unlock admin

Three wrong passwords in a row lock an account for 5 minutes. To unlock `admin` straight away, run this in phpMyAdmin (SQL tab) or with `mysql.exe`:

```
UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE username = 'admin';
```

Importing `project2.sql` again also unlocks it, but it resets all data.

Tables and columns are in [docs/database.md](docs/database.md). The form validation tests are in [docs/testing.md](docs/testing.md).

## Enhancements

Extra features beyond the assignment brief, with the files that hold them.

| Feature | Files |
|---|---|
| The apply form suggests job references from the `jobs` table, and "Apply now" on a job fills in its reference (`apply.php?ref=FE001`) | `apply.php`, `job_render.inc` |
| After an error the form keeps what was typed; after success a redirect stops a refresh from saving the EOI twice | `process_eoi.php`, `apply.php` |
| Job search by keyword with location, work type and team filters | `search.php`, `job_render.inc` |
| HR dashboard: filters and sort in one form, a count per status, 10 EOIs per page | `manage.php` |
| Three wrong passwords lock the account for 5 minutes | `login.php`, `users` table |
| A logged-in manager can add another manager | `register.php` |
| Managers are logged out after 15 minutes without activity | `session.php`, `auth.php` |
| Every POST form on the login and HR pages carries a CSRF token, and logout is POST only | `session.php`, `login.php`, `logout.php`, `manage.php`, `register.php` |

## How we work

### Git setup

Set your name and the email on your GitHub account before your first commit. GitHub only counts a commit toward your profile if the email matches your account.

```
git config --global user.name "Your Name"
git config --global user.email "you@example.com"
```

### Branches and pull requests

`main` is protected. Nobody pushes to it directly.

1. Pull the latest `main`, then make a branch for your card, e.g. `feat/hcm-47-login-session`.
2. Commit with the Jira key in the message, e.g. `feat(HCM-47): add login and session`.
3. Push the branch and open a pull request into `main`.
4. Vinh reviews it. Fix anything Vinh asks for on the same branch.
5. The pull request merges once Vinh approves it.

### Jira

Move your card as you go: To Do → In Progress → In Review (pull request open) → Done (merged into `main`).

### Definition of Done

A card is done when:

- the page works on `http://localhost/project2/`
- Vinh has approved the pull request
- the pull request is merged into `main`
- the Jira card is in Done

## Team

- Nguyen Dang Vinh
- Nguyen Truong Minh Thuy
