# Responsive Multi-Page Business Website with Contact Enquiry System

A responsive business website with a working contact enquiry system and a
secure admin panel, built as part of a BCA Semester 6 Web Development
Internship project at **Creative Web Infotech, Surat**.

---

## Project Overview

This project is a 5-page business website plus a full admin back office.

- **Public pages:** Home, About, Services, Gallery, Contact
- **Front end:** HTML5, CSS3 (Flexbox/Grid/CSS variables), Bootstrap 5, JavaScript
- **Back end:** PHP 8 + MySQL/MariaDB (MySQLi prepared statements)
- **Admin panel:** secure login, dashboard, enquiry management, activity log, settings
- **Enquiry flow:** validated on the client and server, submitted inline via AJAX,
  stored in MySQL, and managed from the admin panel

---

## Features

### Public website
- Responsive navbar, hero, carousel, service/value cards and footer
- Gallery with category filter and image lightbox
- Back-to-top button and active navigation highlighting
- Contact form with client + server validation
- Inline (AJAX) success/error feedback without leaving the page, with a
  graceful no-JavaScript confirmation page as a fallback
- Spam honeypot on the contact form

### Admin panel (`/admin/`)
- Secure sign-in with hashed passwords, CSRF protection and a failed-login
  lockout
- Dashboard with total / unread / replied / today counts, status breakdown,
  recent enquiries and recent activity
- Enquiry list with search, status tabs, pagination and bulk actions
  (mark read / replied / archive / delete)
- Enquiry detail view with the full message, contact links, a pre-filled
  email reply, status workflow and delete
- Automatic "new → read" status when an enquiry is opened
- Activity log auditing logins, status changes, deletions and profile updates
- Profile + password settings
- Secure logout (POST + CSRF)

---

## Project Documentation

The repository also includes the two Word documents submitted for the
internship:

- `Internship Project Report – Aman Maurya.docx` — the full report
- `Internship_Logbook_Aman_Maurya_final.docx` — the daily logbook and weekly reviews

---

## Folder Structure

```text
internship project/
├── index.html
├── about.html
├── services.html
├── gallery.html
├── contact.html
├── css/
│   └── style.css
├── js/
│   └── main.js
├── assets/
│   └── images/
├── php/
│   ├── config.php          # DB credentials + site settings
│   ├── functions.php       # session, CSRF, auth and formatting helpers
│   ├── db_connect.php      # connection + automatic schema/migrations/seed
│   ├── send.php            # contact form handler (AJAX JSON + fallback page)
│   └── enquiries.php       # legacy URL -> redirects to the admin panel
├── admin/
│   ├── index.php           # redirects to dashboard / login
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php
│   ├── enquiries.php
│   ├── enquiry.php
│   ├── actions.php         # status / delete / bulk actions
│   ├── activity.php
│   ├── settings.php
│   ├── includes/
│   │   ├── auth.php
│   │   ├── header.php
│   │   └── footer.php
│   └── assets/
│       ├── admin.css
│       └── admin.js
├── sql/
│   └── database.sql        # optional full schema + seed
└── README.md
```

---

## Quick Start (XAMPP)

1. Install **XAMPP** and place this folder inside `C:\xampp\htdocs\`.
2. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
3. Open the website:
   `http://localhost/internship project/index.html`
   (encode the space as `%20` if your browser needs it:
   `http://localhost/internship%20project/index.html`)
4. Open the admin panel:
   `http://localhost/internship%20project/admin/`

### Database — nothing to import

On first load, `php/db_connect.php` automatically:

- creates the `business_site` database if it does not exist,
- creates the `enquiries`, `admin_users` and `activity_log` tables,
- upgrades an older `enquiries` table by adding the new columns,
- creates a default admin account when none exists.

If you prefer a manual, reproducible setup, import `sql/database.sql` in
phpMyAdmin (`http://localhost/phpmyadmin` → Import).

---

## Admin Login

| Field | Value |
| --- | --- |
| Username | `admin` |
| Password | `admin123` |

> **Change the password** after your first login from **Admin → Settings**.
> The default-credentials hint on the login page disappears automatically once
> the password is changed.

Database credentials can be edited in `php/config.php`
(default XAMPP values: host `localhost`, user `root`, empty password).

---

## How the Enquiry System Works

1. A visitor fills in the contact form on `contact.html`.
2. `js/main.js` validates the fields, then posts them to `php/send.php` via
   `fetch()` and displays the result inline.
3. `php/send.php` re-validates the data server-side, escapes/normalises it and
   stores it with a prepared statement (`status = 'new'`, plus the visitor IP).
4. The enquiry appears immediately in **Admin → Enquiries**.
5. Opening it marks it as **read**; it can be marked **replied**, **archived**
   or deleted, and every action is written to the activity log.

---

## Database Tables

**`enquiries`** — `id`, `name`, `email`, `phone`, `subject`, `message`,
`status` (`new`/`read`/`replied`/`archived`), `ip_address`, `created_at`,
`updated_at`

**`admin_users`** — `id`, `username`, `password_hash`, `full_name`, `email`,
`role`, `last_login`, `created_at`

**`activity_log`** — `id`, `admin_id`, `action`, `details`, `created_at`

---

## Security Notes

- Passwords are stored with PHP `password_hash()` and verified with
  `password_verify()`
- All database queries use **MySQLi prepared statements** (SQL-injection safe)
- CSRF tokens protect every admin form and action
- Admin sessions use `HttpOnly`, `SameSite=Lax` cookies and are regenerated on
  login and after password changes
- Admin pages require authentication; the old public enquiry listing redirects
  to the protected panel
- A failed-login lockout (5 attempts → 30 seconds) slows brute-force attempts
- All output is escaped with `htmlspecialchars()`; the contact form has a
  server-side honeypot
- Set `APP_DEBUG` to `false` in `php/config.php` before deploying

---

## Author

**Aman Maurya**
BCA (Semester 6), SDJ International College
Internship at Creative Web Infotech, Surat
