# Alumni Association Management System

A complete, framework-free PHP + MySQL web application for an alumni community. It includes a searchable alumni directory, a moderated job board, alumni events with RSVPs, and session-based authentication with admin approval and role handling.

## Features

- **Alumni directory** — profiles with name, student ID, passing batch, department, email, phone, workplace, designation, city/country, bio and photo. Card view and compact table view.
- **Search & filters** — keyword, batch, department, workplace, city, job type, company, location, event venue and date range.
- **Job board** — authenticated alumni can post jobs; admins approve them; visitors can browse, filter and view full details with application links/emails.
- **Events** — create reunions/meetups/webinars, browse upcoming and past events, and RSVP/cancel RSVP with attendee counts.
- **Authentication & roles** — `password_hash()` / `password_verify()`, PHP `$_SESSION`, CSRF-protected forms, pending/approved status, admin approval, and alumni/admin roles.
- **Admin console** — approve/reject registrations, approve/delete jobs and events, manage alumni profiles and promote/demote members.
- **Admin account page** — clicking the admin name/avatar opens `admin_profile.php` with account details, overview stats, editable name/email, and profile-photo upload/remove (JPG, PNG, GIF, WebP; max 2 MB).
- **Security** — PDO prepared statements for every query, `htmlspecialchars()` on output, upload validation (type/size) and no PHP execution inside the uploads folder.

## Folder structure

```
htdocs/alumni_system/
├── database.sql                  Schema, indexes and realistic seed data
├── index.php                     Home / overview / recent jobs and events
├── alumni.php                    Directory with batch-wise and keyword filters
├── profile.php                   Public member profile
├── edit_profile.php              Profile editor with photo upload
├── jobs.php                      Job board, filters and job details
├── post_job.php                  Authenticated job posting
├── events.php                    Events, filters, details and RSVP
├── create_event.php              Authenticated event creation
├── login.php                     Login (+ demo credentials)
├── register.php                  Registration (account starts pending)
├── logout.php                    Session logout
├── admin.php                     Admin approval and moderation console
├── config/
│   └── db.php                    PDO connection and shared helpers
├── includes/
│   ├── header.php                Navigation, CSRF/flash output, page head
│   ├── footer.php                Shared footer
│   └── auth.php                  Session, role and permission helpers
└── assets/
    ├── css/style.css             All styling (no frameworks)
    ├── uploads/                  Profile photos (writable by PHP)
    │   └── .htaccess            Blocks PHP execution / directory listing
    └── images/                   Reserved for optional static images
```

## Step-by-step XAMPP setup

1. **Install/start XAMPP.** Open the XAMPP Control Panel and start **Apache** and **MySQL**.
2. **Copy the folder.** Place this entire folder at:
   ```
   C:\xampp\htdocs\alumni_system\
   ```
   The final path must contain `index.php` directly inside `alumni_system` (not another nested folder).
3. **Create the database.** Open `http://localhost/phpmyadmin/`, click **Import**, choose `database.sql` from `htdocs/alumni_system/`, and click **Import**. This creates `alumni_system_db` with all tables and sample data.
4. **Check database credentials.** Open `config/db.php`. XAMPP defaults are:
   ```php
   define('DB_HOST', '127.0.0.1');
   define('DB_NAME', 'alumni_system_db');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```
   Change `DB_USER` / `DB_PASS` only if you set a password for your local MySQL root user.
5. **Allow photo uploads.** Make sure `assets/uploads/` is writable by Apache/PHP. On Windows this is normally already true. On macOS/Linux run:
   ```
   chmod 755 assets/uploads
   ```
6. **Open the app:**
   ```
   http://localhost/alumni_system/
   ```

## Demo logins (after importing `database.sql`)

| Role | Email | Password | Notes |
|---|---|---|---|
| Administrator | `admin@alumni.test` | `admin123` | Can approve members, jobs and events; posts go live immediately |
| Approved alumni | `ayesha.rahman@example.com` | `alumni123` | Can edit profile, post jobs/events and RSVP; posts need approval |
| Pending member | `delwar.hossain@example.com` | `pending123` | Can browse, but cannot publish or RSVP until approved |

All other seeded alumni accounts use the password `alumni123` (for example, `imran.hossain@example.com`, `nusrat.jahan@example.com`, `tanvir.ahmed@example.com`).

## How the moderation flow works

1. A visitor registers → account and profile are created with status **pending**.
2. An admin opens `admin.php` → **Approvals** → **Approve**. The profile then appears in the public directory.
3. An approved alumnus posts a job or event → it is saved with status **pending** and is visible to its author and admins.
4. An admin opens `admin.php` → **Jobs** or **Events** → **Approve**. The post becomes public.
5. Admin posts are published immediately. Pending accounts can log in and browse, but cannot publish or RSVP.

## Common troubleshooting

- **"Database connection failed"** — MySQL is not running, `database.sql` was not imported, or the credentials in `config/db.php` do not match your MySQL setup.
- **404 on a page** — confirm the app sits at `htdocs/alumni_system/` and you are visiting `http://localhost/alumni_system/...` (underscore, not hyphen).
- **Photo upload fails** — check that `assets/uploads/` exists and is writable, and that the image is JPG/PNG/GIF/WEBP under 2 MB. PHP must have the `fileinfo` extension enabled (enabled by default in XAMPP).
- **Sessions lost on refresh** — make sure Apache and PHP are both started from the same XAMPP installation and that cookies are enabled in the browser.

## Customising

- Database credentials: `config/db.php`
- Colours and layout: `assets/css/style.css` (CSS variables at the top)
- Demo accounts and seed content: `database.sql` (re-import after editing to reset the demo data)
