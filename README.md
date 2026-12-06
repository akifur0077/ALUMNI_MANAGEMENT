# Alumni Association Management System

**A simple, friendly home for your alumni community.** Find old classmates, keep your profile up to date, share job opportunities, and bring people together through reunions and meetups — all in one place.

This is a complete PHP + MySQL web application that runs locally on XAMPP. No frameworks, no build tools, no monthly fees — just a clean, working alumni portal you can set up in minutes.

---

## Who is it for?

| You are… | You can… |
|---|---|
| **A visitor** | Browse the alumni directory, search by batch or department, read the job board and see upcoming events. |
| **An alumnus / alumna** | Create an account, build your profile, post jobs, create events, and RSVP to reunions. |
| **An association admin** | Approve new members, moderate job and event posts, manage roles, and keep the community safe. |

---

## What you can do

### 🔎 Find people from your batch
Search the alumni directory by **name, student ID, passing batch, department, workplace or city**. Switch between friendly profile cards and a compact table view. Contact details are shown only to signed-in members, so the public cannot scrape them.

### 👤 Build your alumni profile
Add your photo, current workplace, job role, city/country and a short bio. Update it any time from **Edit profile**. Your profile becomes a permanent way for classmates and employers to find you.

### 💼 Share and discover opportunities
Approved members can post jobs with a title, company, location, job type, description, deadline and an application link or email. Anyone can browse and filter the board — including by job type, company, location and closing date. Posts appear on the board after a quick admin review.

### 🎉 Create events and RSVP
Organise reunions, career fairs, webinars or informal meetups. Add the date, time, venue, description and RSVP instructions. Members can confirm attendance or cancel with one click, and everyone can see how many people are going.

### 🛡️ Keep the community trusted
New accounts start as **pending**. An admin reviews each registration before the profile appears publicly. Jobs and events posted by members are also reviewed before going live. Admins can approve, reject, promote or remove records from a single console.

---

## A quick tour

| Page | What happens there |
|---|---|
| **Home** | Community stats, the latest jobs, upcoming events, and shortcuts to browse by batch. |
| **Directory** | Search and filter the alumni network; open any profile to see full details. |
| **Profile** | A member's public page: batch, department, workplace, bio, shared jobs and hosted events. |
| **Job board** | Browse and filter opportunities; open a job to read the full description and apply. |
| **Events** | Browse upcoming and past events, read details and RSVP. |
| **Admin console** | Approve members, moderate jobs and events, and manage roles. |
| **My account** | Account details, overview stats and photo upload for administrators. |

---

## Tech stack

| Layer | Technology | Why it's used |
|---|---|---|
| **Frontend** | HTML5 | Semantic, accessible page structure |
| | CSS3 (custom, flexbox + grid) | Responsive design without Bootstrap or Tailwind |
| | Vanilla JavaScript | Small interactions only — no build step |
| **Backend** | PHP 8.2 | Server-side pages, sessions and form handling |
| | PDO with prepared statements | Safe database access (no string-built SQL) |
| **Database** | MySQL / MariaDB 10.4 (InnoDB, utf8mb4) | Users, alumni profiles, jobs, events and RSVPs |
| **Server** | Apache 2.4 via XAMPP | Local development environment |
| **Security** | `password_hash()` / `password_verify()` | Bcrypt password storage |
| | CSRF tokens | Protects every state-changing form |
| | `htmlspecialchars()` output escaping | Prevents XSS |
| | Upload validation (MIME + size) | Safe profile photo handling |
| **Tooling** | Git + GitHub | Version control and private remote backup |

**No Composer packages, no npm, no external CSS frameworks.** The entire app is plain files you can read, edit and understand.

---

## Getting started (about 5 minutes)

### 1. Install and start XAMPP
Download XAMPP from [apachefriends.org](https://www.apachefriends.org/) and open the **XAMPP Control Panel**. Start **Apache** and **MySQL**.

### 2. Put the project in place
Place the project folder here:

```
C:\xampp\htdocs\alumni_system\
```

`index.php` must sit directly inside `alumni_system` (not in a nested folder).

### 3. Import the database
1. Open [http://localhost/phpmyadmin/](http://localhost/phpmyadmin/)
2. Click **Import**
3. Choose `database.sql` from the project folder
4. Click **Import**

This creates the `alumni_system_db` database, all tables, and realistic sample data.

### 4. Check the database settings
Open `config/db.php`. The XAMPP defaults are:

```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'alumni_system_db');
define('DB_USER', 'root');
define('DB_PASS', '');
```

Change `DB_USER` / `DB_PASS` only if your local MySQL uses something different.

### 5. Open the app

```
http://localhost/alumni_system/
```

That's it — the home page, directory, jobs and events are ready to explore.

> **Hosting note:** This is a PHP + MySQL application, so it needs a PHP server and a database. **GitHub Pages cannot run it** (Pages only serves static HTML/CSS/JS). To share it online, use PHP hosting such as InfinityFree, 000webhost, cPanel hosting, or a Docker-based service like Render/Railway.

---

## Demo accounts

After importing `database.sql`, you can log in immediately:

| Role | Email | Password | What you can try |
|---|---|---|---|
| **Administrator** | `admin@alumni.test` | `admin123` | Approve members, moderate posts, manage roles; your own posts go live instantly |
| **Approved alumni** | `ayesha.rahman@example.com` | `alumni123` | Edit your profile, post a job or event, RSVP |
| **Pending member** | `delwar.hossain@example.com` | `pending123` | Browse the site, but wait for approval before posting or RSVPing |

All other seeded alumni accounts use the password `alumni123` (for example `imran.hossain@example.com`, `nusrat.jahan@example.com`, `tanvir.ahmed@example.com`).

---

## Roles and approval flow

1. **A visitor registers** → an account and alumni profile are created with the status **pending**.
2. **An admin approves** the member in **Admin console → Approvals** → the profile appears in the public directory.
3. **An approved member posts a job or event** → it is saved as **pending** and visible only to its author and admins.
4. **An admin approves the post** in **Admin console → Jobs / Events** → it becomes public.
5. **Admin posts** are published immediately. Pending members can log in and browse, but cannot post or RSVP until approved.

---

## Project structure

```
alumni_system/
├── database.sql              Schema, indexes and demo data
├── index.php                 Home page with stats, recent jobs and events
├── alumni.php                Directory with batch-wise search and filters
├── profile.php               Public alumni profile
├── edit_profile.php          Profile editor with photo upload
├── jobs.php                  Job board, filters and job details
├── post_job.php              Job posting form
├── events.php                Events, filters, details and RSVP
├── create_event.php          Event creation form
├── login.php                 Login
├── register.php              Registration (starts pending)
├── logout.php                Session logout
├── admin.php                 Admin approval and moderation console
├── admin_profile.php         Admin account and photo management
├── config/
│   └── db.php                PDO connection and shared helpers
├── includes/
│   ├── header.php            Navigation and page head
│   ├── footer.php            Shared footer
│   └── auth.php              Session, role and permission helpers
└── assets/
    ├── css/style.css         All styling (responsive, no frameworks)
    └── uploads/              Profile photos (PHP execution blocked)
```

---

## Security by design

- **Every query** uses PDO prepared statements — no SQL injection through search or filter fields.
- **Every output** is escaped with `htmlspecialchars()` — user content cannot inject scripts.
- **Every form** that changes data includes a CSRF token.
- **Passwords** are stored with `password_hash()` and checked with `password_verify()` — never in plain text.
- **Uploads** are checked by MIME type and size, renamed with random bytes, and stored in a folder where PHP execution is disabled.
- **Roles** are checked on the server for every admin or posting action — hiding a button is never the only protection.

---

## Troubleshooting

| Problem | Fix |
|---|---|
| **"Database connection failed"** | Make sure MySQL is running and `database.sql` was imported. Check the credentials in `config/db.php`. |
| **404 on every page** | Confirm the folder is `htdocs/alumni_system/` and open `http://localhost/alumni_system/` (underscore, not hyphen). |
| **Photo upload fails** | Check that `assets/uploads/` exists and is writable. Use JPG, PNG, GIF or WEBP under 2 MB. |
| **Logged out on refresh** | Make sure Apache and PHP are running from the same XAMPP installation and cookies are enabled. |
| **Pages look unstyled** | Confirm `assets/css/style.css` exists and the URL is `/alumni_system/assets/css/style.css`. |

---

## Make it yours

- **Branding and colours:** edit the CSS variables at the top of `assets/css/style.css`.
- **Database settings:** edit `config/db.php`.
- **Demo accounts and sample content:** edit `database.sql`, then re-import to reset the data.
- **Departments, job types and event wording:** adjust the relevant forms and queries in the page files.

---

Built as a complete, framework-free alumni portal for local XAMPP use. Enjoy reconnecting your community!
