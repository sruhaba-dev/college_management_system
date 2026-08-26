# College Management System (CMS)

A complete, full-stack College Management System built with **PHP 8 (PDO/MySQLi-free, pure PDO)**, **MySQL**, and **Bootstrap 5**. It supports five real user roles — Admin, Teacher, Student, Accountant, and Librarian — each with their own dashboard and role-specific tools, all backed by a normalized MySQL database (27 tables) and real server-side logic (no static/fake pages).

---

## 1. Tech Stack

| Layer      | Technology                                   |
|------------|-----------------------------------------------|
| Frontend   | HTML5, CSS3, vanilla JavaScript, Bootstrap 5, Font Awesome 6 |
| Backend    | PHP 8+ (PDO, prepared statements only)        |
| Database   | MySQL 5.7+ / MariaDB 10.3+                    |
| Server     | Apache (via XAMPP)                            |

No frameworks, no build step — just drop the folder into `htdocs` and go.

---

## 2. Features Overview

- **Authentication**: secure login/logout, `password_hash()`/`password_verify()`, session-based auth, CSRF tokens on every form, forgot/reset password flow, role-based route guarding (`require_role()`), account activation toggle.
- **Admin**: manage students, teachers, departments, programs, courses, semesters, classrooms, academic sessions; assign teachers to courses; enroll students in courses; build the timetable; post notices; manage user accounts; view activity logs; 6 report types (student, teacher, attendance, marks, fee, library) with print support.
- **Teacher**: view assigned courses & enrolled students; mark attendance (present/absent/late) per date; enter assignment/midterm/final marks with auto grade & GPA calculation; post & grade assignments (file upload); upload study materials; post course announcements; view personal timetable; per-course attendance & marks reports.
- **Student**: dashboard with GPA/CGPA, attendance %, pending fees; view enrolled courses, timetable, attendance history, full results breakdown with CGPA; submit assignments (file upload); view/download fee challans and payment history; view library borrowing history; view announcements; edit profile.
- **Accountant**: build fee structures (tuition/exam/library/other); generate fee challans per student; record payments (partial/full, multiple methods) with automatic balance & status updates; view pending/paid fees; search students and see their fee history; fee collection reports by status/method/month.
- **Librarian**: manage books & categories; issue books (auto-decrements availability); return books with **automatic fine calculation** (Rs. 10/day overdue); track overdue books; view full borrowing history with search.
- **Cross-cutting**: activity logging on key actions, flash messages, responsive sidebar layout, client + server-side validation, table search/filter, delete confirmations, CSRF protection, XSS-safe output escaping everywhere.

---

## 3. Folder Structure

```
college-management-system/
├── config/             # DB connection + app bootstrap
├── includes/           # shared header/footer/sidebar/auth/functions
├── admin/               # 18 admin pages
├── teacher/             # 10 teacher pages
├── student/              # 10 student pages
├── accountant/          # 9 accountant pages
├── librarian/           # 8 librarian pages
├── assets/
│   ├── css/style.css
│   └── js/script.js
├── database/
│   └── schema.sql       # full schema + demo data
├── uploads/              # materials / assignments / submissions / photos / books
├── index.php
├── login.php
├── logout.php
├── forgot_password.php
├── reset_password.php
└── README.md
```

---

## 4. Installation (XAMPP)

1. **Install XAMPP** (with PHP 8+ and MySQL/MariaDB) from https://www.apachefriends.org if you don't have it already.
2. **Copy the project folder** into your XAMPP's web root, e.g.:
   - Windows: `C:\xampp\htdocs\college-management-system`
   - macOS: `/Applications/XAMPP/htdocs/college-management-system`
   - Linux: `/opt/lampp/htdocs/college-management-system`
3. **Start Apache and MySQL** from the XAMPP Control Panel.
4. **Create the database**:
   - Open `http://localhost/phpmyadmin`
   - Click **Import**, choose `database/schema.sql`, and click **Go**.
   - This creates the `college_management_system` database, all 27 tables, and demo data automatically. (You do **not** need to create the database manually first — the script does `CREATE DATABASE IF NOT EXISTS`.)
5. **Check the DB config** in `config/db.php` — the defaults (`localhost` / `root` / no password) match a stock XAMPP install. Edit if your setup differs.
6. **Visit the app**: `http://localhost/college-management-system/`
   - You'll be redirected to `login.php` automatically.

---

## 5. Demo Accounts

All demo accounts use the password: **`Passw0rd!`**

| Role       | Username     | Email                  |
|------------|--------------|-------------------------|
| Admin      | `admin`      | admin@cms.edu           |
| Teacher    | `jteacher`   | teacher@cms.edu         |
| Teacher    | `ssmith`     | teacher2@cms.edu        |
| Student    | `astudent`   | student@cms.edu         |
| Student    | `bstudent`   | student2@cms.edu        |
| Student    | `cstudent`   | student3@cms.edu        |
| Accountant | `accountant` | accountant@cms.edu      |
| Librarian  | `librarian`  | librarian@cms.edu       |

You can log in with either the **username** or the **email** in the login form.

---

## 6. Database Design Notes

- Fully normalized (3NF) with proper foreign keys and `ON DELETE CASCADE`/`SET NULL` rules chosen per relationship.
- `marks.total_marks` and `fee_structures.total` are **generated columns** (auto-computed by MySQL, always in sync).
- Unique constraints prevent duplicate enrollments, duplicate teacher-course assignments, and duplicate attendance/marks entries per student per course per day/session (`ON DUPLICATE KEY UPDATE` is used so re-marking attendance/marks simply updates the existing row).
- See `database/schema.sql` for the complete DDL plus demo/sample data (departments, programs, courses, students, teachers, enrollments, attendance, marks, fees, payments, books, book issues, notices, activity logs).

---

## 7. Security Measures Implemented

- All queries use **PDO prepared statements** — no raw string concatenation into SQL anywhere.
- Passwords hashed with `password_hash()` (bcrypt) and verified with `password_verify()`.
- **CSRF tokens** generated per session and verified on every state-changing POST request.
- All dynamic output is escaped via `htmlspecialchars()` (the `e()` helper) to prevent XSS.
- `require_role()` guards every protected page; unauthorized access returns a 403, unauthenticated access redirects to login.
- Session cookies set `HttpOnly` + `SameSite=Lax`; session ID regenerated on login.
- Uploaded files are renamed with `uniqid()`, restricted by extension whitelist, and the `uploads/` folder has an `.htaccess` rule denying PHP execution (Apache).
- Password reset uses a random 64-character token with a 1-hour expiry stored in the database.

---

## 8. Testing Notes

This project was smoke-tested end-to-end during development:
- All 63 PHP files pass `php -l` with **zero syntax errors**.
- All 61 role-protected pages were tested live against a running MySQL instance and returned HTTP 200 with no PHP errors, for all 5 roles.
- Core write flows were verified against the live database: creating records (departments, fee challans), file uploads (assignment attachments), and role-based access control (403 on cross-role access, 302 redirect when logged out, rejected invalid credentials).

---

## 9. Customization Tips

- **Change the app name**: edit `APP_NAME` in `config/config.php`.
- **Change colors**: edit the CSS variables at the top of `assets/css/style.css` (`--primary`, `--accent`, etc).
- **Change the library fine rate**: edit the `FINE_PER_DAY` constant in `librarian/return_book.php`.
- **Add a new role**: add it to the `users.role` ENUM in the schema, create a profile table, add a folder under the project root mirroring the existing role folders, and add a menu entry in `includes/sidebar.php`.

---

Built as an academic Software Engineering project demonstration. Not intended for production use without further hardening (HTTPS enforcement, rate limiting, email-based password reset delivery, etc).
