-- ============================================================================
-- Alumni Association Management System — complete schema + demo data
-- Import this file in phpMyAdmin (Import tab) on your local XAMPP installation.
-- Demo passwords: admin123 (admin), alumni123 (approved alumni), pending123 (pending user)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `alumni_system_db`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `alumni_system_db`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `event_rsvps`;
DROP TABLE IF EXISTS `events`;
DROP TABLE IF EXISTS `jobs`;
DROP TABLE IF EXISTS `alumni`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- Accounts and roles. status = pending accounts wait for admin approval.
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(120) NOT NULL,
  `email`      VARCHAR(190) NOT NULL,
  `password`   VARCHAR(255) NOT NULL COMMENT 'password_hash() / password_verify()',
  `role`       ENUM('admin','alumni') NOT NULL DEFAULT 'alumni',
  `status`     ENUM('pending','approved') NOT NULL DEFAULT 'pending',
  `photo`      VARCHAR(255) NULL DEFAULT NULL COMMENT 'Account photo inside assets/uploads/',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Alumni profiles. One optional profile per user account.
-- ----------------------------------------------------------------------------
CREATE TABLE `alumni` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NULL DEFAULT NULL,
  `full_name`  VARCHAR(120) NOT NULL,
  `student_id` VARCHAR(50) NOT NULL,
  `batch_year` SMALLINT UNSIGNED NOT NULL COMMENT 'Passing batch / year',
  `department` VARCHAR(100) NOT NULL,
  `email`      VARCHAR(190) NOT NULL,
  `phone`      VARCHAR(40) NULL DEFAULT NULL,
  `workplace`  VARCHAR(150) NULL DEFAULT NULL,
  `job_role`   VARCHAR(120) NULL DEFAULT NULL,
  `city`       VARCHAR(80) NULL DEFAULT NULL,
  `country`    VARCHAR(80) NOT NULL DEFAULT 'Bangladesh',
  `photo`      VARCHAR(255) NULL DEFAULT NULL COMMENT 'Filename inside assets/uploads/',
  `bio`        TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_alumni_student_id` (`student_id`),
  UNIQUE KEY `uq_alumni_user_id` (`user_id`),
  KEY `idx_alumni_batch` (`batch_year`),
  KEY `idx_alumni_department` (`department`),
  KEY `idx_alumni_workplace` (`workplace`),
  CONSTRAINT `fk_alumni_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Job board. New posts are pending until an admin approves them.
-- ----------------------------------------------------------------------------
CREATE TABLE `jobs` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`          INT UNSIGNED NOT NULL,
  `title`            VARCHAR(150) NOT NULL,
  `company`          VARCHAR(150) NOT NULL,
  `location`         VARCHAR(120) NOT NULL,
  `job_type`         ENUM('Full-time','Part-time','Internship','Contract','Remote') NOT NULL DEFAULT 'Full-time',
  `description`      TEXT NOT NULL,
  `application_link` VARCHAR(255) NULL DEFAULT NULL,
  `application_email` VARCHAR(190) NULL DEFAULT NULL,
  `deadline`         DATE NOT NULL,
  `status`           ENUM('pending','approved') NOT NULL DEFAULT 'pending',
  `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_jobs_status` (`status`),
  KEY `idx_jobs_deadline` (`deadline`),
  CONSTRAINT `fk_jobs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Events / reunions / meetups. New posts are pending until approved.
-- ----------------------------------------------------------------------------
CREATE TABLE `events` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `title`      VARCHAR(150) NOT NULL,
  `event_date` DATE NOT NULL,
  `event_time` TIME NULL DEFAULT NULL,
  `venue`      VARCHAR(150) NOT NULL,
  `description` TEXT NOT NULL,
  `rsvp_info`  VARCHAR(255) NULL DEFAULT NULL,
  `status`     ENUM('pending','approved') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_events_status` (`status`),
  KEY `idx_events_date` (`event_date`),
  CONSTRAINT `fk_events_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- RSVPs: one record per (event, member).
-- ----------------------------------------------------------------------------
CREATE TABLE `event_rsvps` (
  `event_id`   INT UNSIGNED NOT NULL,
  `user_id`    INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`event_id`, `user_id`),
  CONSTRAINT `fk_rsvps_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rsvps_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Demo accounts (bcrypt hashes generated with password_hash()).
-- ----------------------------------------------------------------------------
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `status`) VALUES
 (1, 'Campus Administrator', 'admin@alumni.test', '$2y$10$NjKkMFLHFO.xwVte7H.A5O6KZv1rGCfq6YvcBOzZ9Do5BKfIkUe7i', 'admin',   'approved'),
 (2, 'Ayesha Rahman',       'ayesha.rahman@example.com', '$2y$10$0yUSDeD5kuxLnmSrDJtopuqVF7B.kuLSrX8pRfT.z2YNHtI8CAreu', 'alumni',  'approved'),
 (3, 'Imran Hossain',       'imran.hossain@example.com', '$2y$10$0yUSDeD5kuxLnmSrDJtopuqVF7B.kuLSrX8pRfT.z2YNHtI8CAreu', 'alumni',  'approved'),
 (4, 'Nusrat Jahan',        'nusrat.jahan@example.com', '$2y$10$0yUSDeD5kuxLnmSrDJtopuqVF7B.kuLSrX8pRfT.z2YNHtI8CAreu', 'alumni',  'approved'),
 (5, 'Tanvir Ahmed',        'tanvir.ahmed@example.com', '$2y$10$0yUSDeD5kuxLnmSrDJtopuqVF7B.kuLSrX8pRfT.z2YNHtI8CAreu', 'alumni',  'approved'),
 (6, 'Sabiha Islam',        'sabiha.islam@example.com', '$2y$10$0yUSDeD5kuxLnmSrDJtopuqVF7B.kuLSrX8pRfT.z2YNHtI8CAreu', 'alumni',  'approved'),
 (7, 'Rahim Uddin',         'rahim.uddin@example.com', '$2y$10$0yUSDeD5kuxLnmSrDJtopuqVF7B.kuLSrX8pRfT.z2YNHtI8CAreu', 'alumni',  'approved'),
 (8, 'Priya Das',           'priya.das@example.com', '$2y$10$0yUSDeD5kuxLnmSrDJtopuqVF7B.kuLSrX8pRfT.z2YNHtI8CAreu', 'alumni',  'approved'),
 (9, 'Delwar Hossain',      'delwar.hossain@example.com', '$2y$10$1l8kmYXlOO2.k/8PX0qTW.edI2e/AahLLDtfFdFee6/ZwqJ0qiq4m', 'alumni', 'pending');

-- ----------------------------------------------------------------------------
-- Alumni profiles (approved profiles are public, pending ones are hidden).
-- ----------------------------------------------------------------------------
INSERT INTO `alumni` (`id`, `user_id`, `full_name`, `student_id`, `batch_year`, `department`, `email`, `phone`, `workplace`, `job_role`, `city`, `country`, `photo`, `bio`) VALUES
 (1, 2, 'Ayesha Rahman', 'STU-2016-014', 2016, 'Computer Science', 'ayesha.rahman@example.com', '+880 1711-220014', 'NextGen Solutions', 'Senior Software Engineer', 'Dhaka', 'Bangladesh', 'alumni_1_75dad7d3661775a4.jpg', 'Backend developer focused on PHP, APIs and mentoring new graduates.'),
 (2, 3, 'Imran Hossain', 'STU-2017-031', 2017, 'Business Administration', 'imran.hossain@example.com', '+880 1715-660031', 'Greenfield Foods', 'Marketing Manager', 'Chittagong', 'Bangladesh', NULL, 'Brand strategy and go-to-market planning in the FMCG sector.'),
 (3, 4, 'Nusrat Jahan', 'STU-2018-008', 2018, 'Design & Architecture', 'nusrat.jahan@example.com', '+880 1819-440008', 'Canvas Studio', 'Product Designer', 'Dhaka', 'Bangladesh', NULL, 'Designing accessible digital products and leading design sprints.'),
 (4, 5, 'Tanvir Ahmed', 'STU-2015-022', 2015, 'Electrical Engineering', 'tanvir.ahmed@example.com', '+880 1677-330022', 'Horizon Analytics', 'Data Analyst', 'Dhaka', 'Bangladesh', NULL, 'Turning messy data into decisions. Loves Python and visualization.'),
 (5, 6, 'Sabiha Islam', 'STU-2019-045', 2019, 'Computer Science', 'sabiha.islam@example.com', '+880 1790-880045', 'Bright Labs', 'Product Manager', 'Dhaka', 'Bangladesh', NULL, 'Working on developer tools and community programs.'),
 (6, 7, 'Rahim Uddin', 'STU-2014-011', 2014, 'Accounting & Finance', 'rahim.uddin@example.com', '+880 1712-550011', 'Metro Logistics', 'Operations Lead', 'Sylhet', 'Bangladesh', NULL, 'Operations, process improvement and supply chain planning.'),
 (7, 8, 'Priya Das', 'STU-2020-027', 2020, 'English Literature', 'priya.das@example.com', '+880 1822-770027', 'Insight Works', 'UX Researcher', 'Remote', 'Bangladesh', NULL, 'Researching how people use products and sharing findings with teams.'),
 (8, 9, 'Delwar Hossain', 'STU-2021-052', 2021, 'Computer Science', 'delwar.hossain@example.com', '+880 1733-990052', 'Freelance', 'Web Developer', 'Khulna', 'Bangladesh', NULL, 'Recent graduate building small web applications for local businesses.');

-- ----------------------------------------------------------------------------
-- Jobs (approved ones are public; pending ones are visible to their author
-- and to admins).
-- ----------------------------------------------------------------------------
INSERT INTO `jobs` (`id`, `user_id`, `title`, `company`, `location`, `job_type`, `description`, `application_link`, `application_email`, `deadline`, `status`) VALUES
 (1, 3, 'Senior PHP Developer', 'NextGen Solutions', 'Dhaka, Bangladesh', 'Full-time',
  'We are hiring an experienced PHP developer to build and maintain web platforms for our clients. You will work with PDO/MySQL, REST APIs and a modern front end. Experience with Laravel is a plus, but strong core PHP is essential.',
  'https://example.com/careers/php-developer', 'careers@nextgen.example.com', '2026-12-20', 'approved'),
 (2, 4, 'Product Designer', 'Canvas Studio', 'Remote', 'Remote',
  'Join our small design team to shape end-to-end product experiences. You will run discovery sessions, create prototypes and partner closely with engineers. Please include a portfolio link with your application.',
  'https://example.com/jobs/product-designer', NULL, '2026-12-31', 'approved'),
 (3, 5, 'Marketing Manager', 'Greenfield Foods', 'Chittagong, Bangladesh', 'Full-time',
  'Own brand campaigns and digital channels for a growing food company. The right candidate has 4+ years of FMCG marketing experience and strong communication skills.',
  NULL, 'hr@greenfield.example.com', '2026-12-10', 'approved'),
 (4, 6, 'Data Analyst (Contract)', 'Horizon Analytics', 'Dhaka, Bangladesh', 'Contract',
  'Six-month contract to build dashboards and reports for a retail client. Strong SQL, spreadsheet modelling and presentation skills are required.',
  'https://example.com/contracts/data-analyst', NULL, '2027-01-15', 'approved'),
 (5, 2, 'Software Engineering Intern', 'Bright Labs', 'Dhaka, Bangladesh', 'Internship',
  'Paid three-month internship for students and recent graduates. You will pair with mentors, write tests and ship small features to production.',
  NULL, 'internships@brightlabs.example.com', '2026-12-05', 'approved'),
 (6, 7, 'Operations Associate', 'Metro Logistics', 'Sylhet, Bangladesh', 'Full-time',
  'Coordinate daily dispatch operations, maintain records and support the warehouse team. Comfort with spreadsheets and a can-do attitude are important.',
  NULL, 'jobs@metrologistics.example.com', '2026-11-20', 'approved'),
 (7, 8, 'UX Researcher', 'Insight Works', 'Remote', 'Remote',
  'Plan and run usability studies, interview customers and turn insights into product recommendations. This role is open to alumni in any location.',
  'https://example.com/careers/ux-researcher', NULL, '2027-01-30', 'pending'),
 (8, 5, 'Finance Officer', 'United Bank', 'Dhaka, Bangladesh', 'Full-time',
  'Handle daily reconciliations, prepare management reports and support audit work for our branch network.',
  NULL, 'recruitment@unitedbank.example.com', '2026-12-28', 'pending');

-- ----------------------------------------------------------------------------
-- Events.
-- ----------------------------------------------------------------------------
INSERT INTO `events` (`id`, `user_id`, `title`, `event_date`, `event_time`, `venue`, `description`, `rsvp_info`, `status`) VALUES
 (1, 1, 'Annual Alumni Reunion 2026', '2026-12-19', '18:00:00', 'Grand Ballroom, Hotel Sheraton, Dhaka',
  'Our biggest gathering of the year: dinner, speeches, batch photos and live music. Bring your family and reconnect with old friends.',
  'RSVP by 10 Dec 2026 · contact events@alumni.test', 'approved'),
 (2, 2, 'Career Fair & Networking Night', '2026-12-05', '15:00:00', 'Main Auditorium, Campus',
  'Meet recruiters from 15+ organisations, attend short CV workshops and find your next opportunity. Free entry for registered alumni.',
  'Register at the desk or email careers@alumni.test', 'approved'),
 (3, 4, 'Webinar: Building a Product Career', '2027-01-16', '20:00:00', 'Online (Zoom)',
  'A candid conversation with alumni working as product managers and designers, followed by a live Q&A session.',
  'Zoom link is shared with confirmed RSVPs', 'approved'),
 (4, 6, 'Welcome Meetup for Fresh Graduates', '2026-11-15', '16:00:00', 'Campus Café',
  'An informal meetup for the Class of 2026 and 2027 to swap advice, find mentors and learn how the alumni network works.',
  'Walk-ins welcome · snacks provided', 'approved'),
 (5, 7, 'Alumni Cricket Tournament', '2027-02-07', '09:00:00', 'City Cricket Stadium, Dhaka',
  'Friendly inter-batch cricket tournament with lunch and a prize ceremony. Teams of eight; solo players are welcome.',
  'Confirm your team by 25 Jan 2027', 'pending');

-- ----------------------------------------------------------------------------
-- Sample RSVPs.
-- ----------------------------------------------------------------------------
INSERT INTO `event_rsvps` (`event_id`, `user_id`) VALUES
 (1, 2), (1, 3), (1, 4), (1, 5),
 (2, 4), (2, 5), (2, 6), (2, 8),
 (3, 2), (3, 7),
 (4, 3), (4, 8);

-- ----------------------------------------------------------------------------
-- Useful overview
-- ----------------------------------------------------------------------------
SELECT 'alumni_system_db imported successfully' AS status;
SELECT COUNT(*) AS users FROM users;
SELECT COUNT(*) AS alumni_profiles FROM alumni;
SELECT COUNT(*) AS jobs FROM jobs;
SELECT COUNT(*) AS events FROM events;
