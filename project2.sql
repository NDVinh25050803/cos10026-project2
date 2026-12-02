-- Full database for the SwinEduTech site: every table plus seed data. Author: Nguyen Dang Vinh.
-- Import into an empty server (phpMyAdmin Import, or mysql < project2.sql).
-- Re-running it drops and recreates every table, so all data goes back to this seed.
CREATE DATABASE IF NOT EXISTS hcm_thursdaymorning_09 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hcm_thursdaymorning_09;
SET NAMES utf8mb4;

-- Job tables and the three Part 1 jobs.
-- Closing dates are later than Part 1 (30 Nov) so the jobs stay open for the demo.
DROP TABLE IF EXISTS job_responsibilities;
DROP TABLE IF EXISTS job_requirements;
DROP TABLE IF EXISTS jobs;
DROP TABLE IF EXISTS perks;

CREATE TABLE jobs (
  job_ref      CHAR(5)      NOT NULL,
  title        VARCHAR(100) NOT NULL,
  team         VARCHAR(50)  NOT NULL,
  location     VARCHAR(100) NOT NULL,
  work_type    VARCHAR(50)  NOT NULL,
  salary       VARCHAR(100) NOT NULL,
  reports_to   VARCHAR(100) NOT NULL,
  summary      TEXT         NOT NULL,
  closing_date DATE         NOT NULL,
  PRIMARY KEY (job_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE job_responsibilities (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_ref     CHAR(5)      NOT NULL,
  sort_order  TINYINT UNSIGNED NOT NULL,
  description VARCHAR(255) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_resp_job (job_ref, sort_order),
  CONSTRAINT fk_resp_job FOREIGN KEY (job_ref) REFERENCES jobs (job_ref)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE job_requirements (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_ref     CHAR(5)      NOT NULL,
  type        ENUM('essential','preferable') NOT NULL,
  sort_order  TINYINT UNSIGNED NOT NULL,
  description VARCHAR(255) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_req_job (job_ref, type, sort_order),
  CONSTRAINT fk_req_job FOREIGN KEY (job_ref) REFERENCES jobs (job_ref)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Perks apply to every job (the "Working at SwinEduTech" box).
CREATE TABLE perks (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  sort_order  TINYINT UNSIGNED NOT NULL,
  description VARCHAR(255) NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO jobs (job_ref, title, team, location, work_type, salary, reports_to, summary, closing_date) VALUES
('FE001', 'Front-End Developer', 'Engineering', 'Melbourne (Hawthorn), hybrid', 'Full-time, permanent',
 '$95,000 to $120,000 a year plus super', 'Lead Front-End Engineer',
 'You will build the student and teacher pages of our learning platform and keep them fast and accessible to WCAG 2.2 AA. In your first three months you will learn our component library, fix accessibility bugs on the quiz pages and ship your first feature with a senior developer.',
 '2026-12-31'),
('FS002', 'Full-Stack Developer', 'Engineering', 'Remote, Australia', 'Full-time, permanent',
 '$100,000 to $125,000 a year plus super', 'Engineering Manager',
 'You will build features across the whole platform, from the teacher dashboard to the services behind it. Student data is at the centre of this role, so you will help keep it secure and private while the platform grows.',
 '2026-12-31'),
('UX003', 'UI/UX Designer', 'Design', 'Melbourne (Hawthorn), hybrid', 'Part-time, 3 days a week',
 '$90,000 to $115,000 a year pro rata plus super', 'Head of Product Design',
 'You will design new features for our online classroom app. You will talk with teachers and students to find out what they need, then design screens that are clear and inclusive. Your first project is a redesign of the assignment upload screen, which students told us is confusing on phones.',
 '2026-12-31');

INSERT INTO job_responsibilities (job_ref, sort_order, description) VALUES
('FE001', 1, 'Build page layouts and components with HTML, CSS and JavaScript.'),
('FE001', 2, 'Test pages with screen readers and keyboard only navigation.'),
('FE001', 3, 'Fix bugs reported by teachers and students.'),
('FE001', 4, 'Review code from other developers.'),
('FE001', 5, 'Turn designer mock-ups into working pages.'),
('FS002', 1, 'Build features end to end with Node.js, PostgreSQL and our front-end components.'),
('FS002', 2, 'Design and maintain the APIs used by our web and mobile apps.'),
('FS002', 3, 'Protect student data with secure coding and careful access control.'),
('FS002', 4, 'Write automated tests and review pull requests.'),
('UX003', 1, 'Run interviews and user tests with teachers and students.'),
('UX003', 2, 'Create wireframes, prototypes and final designs in Figma.'),
('UX003', 3, 'Check colour contrast and text size in every design.'),
('UX003', 4, 'Keep our design system up to date.');

INSERT INTO job_requirements (job_ref, type, sort_order, description) VALUES
('FE001', 'essential',  1, '2 or more years building websites with HTML, CSS and JavaScript'),
('FE001', 'essential',  2, 'Good understanding of semantic HTML and WCAG'),
('FE001', 'essential',  3, 'Experience using Git in a team'),
('FE001', 'essential',  4, 'Right to work in Australia'),
('FE001', 'preferable', 1, 'Experience with React or Vue'),
('FE001', 'preferable', 2, 'Worked on a learning management system before'),
('FS002', 'essential',  1, '3 or more years of full-stack web development'),
('FS002', 'essential',  2, 'Experience with Node.js or a similar back-end language, and SQL'),
('FS002', 'essential',  3, 'Working knowledge of the OWASP Top 10 security risks'),
('FS002', 'essential',  4, 'Right to work in Australia'),
('FS002', 'preferable', 1, 'Knowledge of the Australian Privacy Principles'),
('FS002', 'preferable', 2, 'Experience deploying to a cloud platform such as AWS'),
('UX003', 'essential',  1, 'A portfolio showing web or app design work'),
('UX003', 'essential',  2, 'Strong skills in Figma'),
('UX003', 'essential',  3, 'Knowledge of accessible design'),
('UX003', 'essential',  4, 'Basic HTML and CSS, so you can work closely with developers'),
('UX003', 'essential',  5, 'Right to work in Australia'),
('UX003', 'preferable', 1, 'Background in teaching or education'),
('UX003', 'preferable', 2, 'Experience testing designs with screen readers');

INSERT INTO perks (sort_order, description) VALUES
(1, 'Hybrid work with 3 days from home'),
(2, '$1,500 yearly learning budget'),
(3, '5 extra days of leave'),
(4, 'Paid accessibility training');

-- eoi: one row per job application from apply.php.
DROP TABLE IF EXISTS eoi;

CREATE TABLE eoi (
  EOInumber        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_ref          CHAR(5)      NOT NULL,
  first_name       VARCHAR(20)  NOT NULL,
  last_name        VARCHAR(20)  NOT NULL,
  dob              DATE         NOT NULL,
  gender           ENUM('female','male','other','not_say') NOT NULL,
  -- Address, suburb and email are stored escaped, so they get extra room.
  street_address   VARCHAR(255) NOT NULL,
  suburb           VARCHAR(255) NOT NULL,
  state            ENUM('VIC','NSW','QLD','NT','WA','SA','TAS','ACT') NOT NULL,
  postcode         CHAR(4)      NOT NULL,
  email            VARCHAR(255) NOT NULL,
  phone            VARCHAR(12)  NOT NULL,
  -- One column per skill checkbox: 1 = ticked.
  skill_html_css   TINYINT(1)   NOT NULL DEFAULT 0,
  skill_javascript TINYINT(1)   NOT NULL DEFAULT 0,
  skill_ui_ux      TINYINT(1)   NOT NULL DEFAULT 0,
  skill_python     TINYINT(1)   NOT NULL DEFAULT 0,
  other_skills     TEXT         NULL,
  status           ENUM('New','Current','Final') NOT NULL DEFAULT 'New',
  created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (EOInumber),
  KEY idx_eoi_job_ref (job_ref),
  KEY idx_eoi_name (last_name, first_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample applications, all made up. Text is stored HTML-escaped, as process_eoi.php saves it.
INSERT INTO eoi (job_ref, first_name, last_name, dob, gender, street_address, suburb, state, postcode,
                 email, phone, skill_html_css, skill_javascript, skill_ui_ux, skill_python, other_skills, status) VALUES
('FE001', 'Anna',  'Tran',    '2000-05-15', 'female',  '12 O&#039;Connell St', 'Hawthorn',   'VIC', '3122', 'anna.tran@example.com',  '0412345678',   1, 1, 0, 0, 'React, screen reader testing', 'New'),
('FE001', 'Ben',   'Walker',  '1995-11-02', 'male',    '8 George St',          'Sydney',     'NSW', '2000', 'ben.walker@example.com', '0298765432',   1, 1, 1, 0, '', 'Current'),
('FE001', 'Chloe', 'Nguyen',  '1998-02-28', 'female',  '45 Swan St',           'Richmond',   'VIC', '3121', 'chloe.n@example.com',    '0433111222',   1, 1, 0, 1, 'Vue, Git', 'Final'),
('FS002', 'Daniel','Smith',   '1990-07-19', 'male',    '3 Adelaide Tce',       'Perth',      'WA',  '6000', 'dan.smith@example.com',  '0891234567',   1, 1, 0, 1, 'Node.js, PostgreSQL, AWS', 'New'),
('FS002', 'Emma',  'Brown',   '1993-09-30', 'other',   '27 Queen St',          'Brisbane',   'QLD', '4000', 'emma.brown@example.com', '0711223344',   1, 1, 0, 0, '', 'Current'),
('UX003', 'Grace', 'Lee',     '2001-03-08', 'female',  '19 Rundle Mall',       'Adelaide',   'SA',  '5000', 'grace.lee@example.com',  '0455667788',   1, 0, 1, 0, 'Figma, user interviews', 'New'),
('UX003', 'Henry', 'Wilson',  '1987-12-12', 'not_say', '5 Elizabeth St',       'Hobart',     'TAS', '7000', 'h.wilson@example.com',   '0362001122',   1, 0, 1, 0, 'Teaching background', 'Final'),
('UX003', 'Isla',  'Kaur',    '1999-06-21', 'female',  '2 Mort St',            'Braddon',    'ACT', '2612', 'isla.kaur@example.com',  '0261234567',   1, 1, 1, 0, '', 'New');

-- users: HR manager logins for manage.php.
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username        VARCHAR(50)  NOT NULL,
  password_hash   VARCHAR(255) NOT NULL,
  -- Used to lock the account after too many wrong passwords.
  failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until    DATETIME     NULL,
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- admin / admin. The hash comes from PHP password_hash('admin', PASSWORD_DEFAULT).
INSERT INTO users (username, password_hash) VALUES
('admin', '$2y$12$J9U5txMWl6338uc.w4/iLuCGA4Tn9zS/9I2wt9aIk/1G9BsdreyUK');

-- About page tables, seeded with Part 1 and Part 2 data.

DROP TABLE IF EXISTS contributions;
DROP TABLE IF EXISTS fun_facts;
DROP TABLE IF EXISTS members;

CREATE TABLE members (
  member_id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name         VARCHAR(100) NOT NULL,
  student_id        VARCHAR(10)  NOT NULL,
  quote_vi          VARCHAR(255) NOT NULL,
  quote_translation VARCHAR(255) NOT NULL,
  sort_order        TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (member_id),
  UNIQUE KEY uq_members_student_id (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- part = assignment part (1 or 2).
CREATE TABLE contributions (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  member_id   INT UNSIGNED NOT NULL,
  part        TINYINT UNSIGNED NOT NULL,
  sort_order  TINYINT UNSIGNED NOT NULL,
  description VARCHAR(255) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_contrib_member (member_id, part, sort_order),
  CONSTRAINT fk_contrib_member FOREIGN KEY (member_id) REFERENCES members (member_id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per member. Snack is the Vietnamese name, snack_english the meaning.
CREATE TABLE fun_facts (
  member_id     INT UNSIGNED NOT NULL,
  dream_job     VARCHAR(100) NOT NULL,
  snack         VARCHAR(100) NOT NULL,
  snack_english VARCHAR(100) NOT NULL,
  hometown      VARCHAR(100) NOT NULL,
  PRIMARY KEY (member_id),
  CONSTRAINT fk_facts_member FOREIGN KEY (member_id) REFERENCES members (member_id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO members (member_id, full_name, student_id, quote_vi, quote_translation, sort_order) VALUES
(1, 'Nguyen Dang Vinh', 'SWS00172', 'Có công mài sắt, có ngày nên kim.',
 'If you keep grinding an iron bar, one day it becomes a needle. Hard work pays off.', 1),
(2, 'Nguyen Truong Minh Thuy', 'SWD00450', 'Đi một ngày đàng, học một sàng khôn.',
 'Travel for one day and you gain a basket of wisdom. Every new experience teaches you something.', 2);

INSERT INTO contributions (member_id, part, sort_order, description) VALUES
(1, 1, 1, 'Built jobs.html and about.html'),
(1, 1, 2, 'Wrote the colour variables, typography and layout in style.css used by all four pages'),
(1, 1, 3, 'Ran HTML validation and accessibility checks on all pages'),
(2, 1, 1, 'Built index.html and apply.html'),
(2, 1, 2, 'Set up the Jira board for the project'),
(2, 1, 3, 'Deployed the website on GitHub Pages'),
(1, 2, 1, 'Set up the PHP project on XAMPP: settings.php, the database connection and the shared header, menu and footer'),
(1, 2, 2, 'Designed the database and wrote the SQL for the eoi, jobs, users and About page tables'),
(1, 2, 3, 'Made jobs.php load from the database and built the job search page with filters'),
(1, 2, 4, 'Built manage.php: list, filter, sort, change status, delete by job reference and pages of 10'),
(1, 2, 5, 'Added the login lockout, the add-manager page and the About page from the database'),
(1, 2, 6, 'Reviewed every pull request before it was merged'),
(2, 2, 1, 'Wrote process_eoi.php: server-side checks on every field and a prepared insert into the eoi table'),
(2, 2, 2, 'Blocked direct access to process_eoi.php and listed all form errors on one page'),
(2, 2, 3, 'Built the login, the session setup, the access check on manage.php and logout'),
(2, 2, 4, 'Wrote the validation and security test plan in docs/testing.md');

INSERT INTO fun_facts (member_id, dream_job, snack, snack_english, hometown) VALUES
(1, 'AI Engineer',     'Cà phê sữa đá',  'iced milk coffee',  'Buon Ma Thuot, Dak Lak'),
(2, 'DevOps Engineer', 'Bánh tráng trộn', 'rice paper salad', 'Ho Chi Minh City');

