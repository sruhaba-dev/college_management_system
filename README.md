College Management System (CMS)

A complete College Management System developed using PHP 8+, MySQL, HTML5, CSS3, JavaScript, Bootstrap 5, and Font Awesome.

The system provides separate dashboards and role-based functionality for Admin, Teacher, Student, Accountant, and Librarian users.

📌 Project Overview

The College Management System is designed to digitize and simplify common academic and administrative activities in a college.

It includes:

Secure authentication and role-based authorization

Student, teacher, accountant, librarian, and admin management

Course and enrollment management

Attendance and marks management

Assignment and study-material management

Fee challans and payment tracking

Library book management

Timetable management

Notices and announcements

Activity logging

Password reset functionality

File uploads and submissions

🛠️ Technologies Used

Category

Technology

Frontend

HTML5, CSS3, JavaScript

UI Framework

Bootstrap 5

Icons

Font Awesome 6

Backend

PHP 8+

Database

MySQL / MariaDB

Database Access

PDO

Server

Apache / XAMPP

No external PHP framework or build process is required.

👥 User Roles

1. Admin

Manage students, teachers, departments, programs, courses, semesters, sessions, and classrooms

Assign teachers to courses

Enroll students in courses

Create timetables

Manage notices and user accounts

View activity logs

Generate reports

Manage profile

2. Teacher

View assigned courses and enrolled students

Mark attendance

Enter marks and manage results

Create and grade assignments

Upload study materials

Post course announcements

View timetable

View attendance and marks reports

Manage profile

3. Student

View dashboard

View enrolled courses and timetable

View attendance

View results and GPA/CGPA

Submit assignments

View study materials and notices

View fees, challans, and payment history

View library history

Manage profile

4. Accountant

Create fee structures

Generate student fee challans

Record payments

Track pending and paid fees

View student fee history

Generate fee reports

Manage profile

5. Librarian

Manage books and categories

Issue and return books

Automatically calculate overdue fines

Track overdue books

View borrowing history

Manage profile

📂 Project Structure

college-management-system/
│
├── admin/                  # Admin dashboard and management pages
├── teacher/                # Teacher dashboard and academic functions
├── student/                # Student dashboard and academic functions
├── accountant/             # Fee and payment management
├── librarian/              # Library management
│
├── assets/
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── script.js
│
├── config/
│   ├── config.php
│   └── db.php
│
├── database/
│   └── schema.sql
│
├── includes/
│   ├── auth.php
│   ├── footer.php
│   ├── functions.php
│   ├── header.php
│   └── sidebar.php
│
├── uploads/
│   ├── assignments/
│   ├── books/
│   ├── materials/
│   ├── photos/
│   └── submissions/
│
├── index.php
├── login.php
├── logout.php
├── forgot_password.php
├── reset_password.php
└── README.md

💻 Installation and Setup

Step 1 — Install XAMPP

Install XAMPP with Apache, PHP, and MySQL/MariaDB.

Step 2 — Copy the Project

Place the project folder inside the XAMPP htdocs directory:

C:\xampp\htdocs\college-management-system

Step 3 — Start XAMPP

Open the XAMPP Control Panel and start:

Apache

MySQL

Step 4 — Import the Database

Open:

http://localhost/phpmyadmin

Open the Import tab.

Select:

database/schema.sql

Click Go.

The SQL file creates the college_management_system database and its tables.

Step 5 — Check Database Configuration

Open:

config/db.php

Default XAMPP settings are:

Host: localhost
Database: college_management_system
Username: root
Password: empty

If your MySQL credentials are different, update config/db.php.

Step 6 — Run the Project

Open:

http://localhost/college-management-system/

The application will redirect to the login page.

🔐 Demo Accounts

For academic demonstration, the database contains sample accounts.

Default demo password:

Passw0rd!

Role

Username

Admin

admin

Teacher

jteacher

Teacher

ssmith

Student

astudent

Student

bstudent

Student

cstudent

Accountant

accountant

Librarian

librarian

Users can log in using either their username or registered email address.

Security note: These are demonstration credentials only. Change or remove them before using the application in a real production environment.

🗄️ Database

The project contains a normalized MySQL database with 27 tables, including:

Users

Departments

Programs

Academic Sessions

Semesters

Classrooms

Courses

Teachers

Students

Accountants

Librarians

Teacher-Course Assignments

Enrollments

Attendance

Marks

Assignments

Submissions

Materials

Timetable

Fee Structures

Fees

Payments

Book Categories

Books

Book Issues

Notices

Activity Logs

The database uses foreign keys and appropriate relationships between entities.

🔒 Security Features

The system includes several server-side security measures:

PDO prepared statements

Password hashing using password_hash()

Password verification using password_verify()

Session-based authentication

Role-based access control

CSRF token protection

Session ID regeneration after login

HTML output escaping to reduce XSS risks

File-extension validation for uploads

Protected upload directory

Password reset tokens with expiration

HTTP security headers

Account activation/deactivation

📊 Main Modules

Academic Management

Departments

Programs

Courses

Semesters

Academic sessions

Enrollments

Timetable

Student Management

Student profiles

Attendance

Results

GPA/CGPA

Assignments

Fees

Notices

Teacher Management

Assigned courses

Attendance

Marks

Assignments

Materials

Announcements

Financial Management

Fee structures

Fee challans

Payments

Pending fees

Paid fees

Fee reports

Library Management

Books

Categories

Book issuing

Book returns

Overdue tracking

Fine calculation

Borrowing history

Administration

User management

Activity logs

Reports

Departments

Programs

Courses

Sessions

Semesters

Classrooms

🧪 Testing

The supplied project contains 67 PHP files and the PHP source files were checked for syntax errors successfully.

The database schema contains 27 tables.

The application is intended to be run locally using XAMPP for academic/project demonstration.

🎨 Customization

Change Application Name

Edit:

config/config.php

and update:

define('APP_NAME', 'College Management System');

Change Database Settings

Edit:

config/db.php

Change UI Styling

Main stylesheet:

assets/css/style.css

Change JavaScript Behavior

Main JavaScript file:

assets/js/script.js

⚠️ Important Notes

This project is intended primarily for academic and demonstration purposes.

Do not use the default demo credentials in a production deployment.

For public deployment, use HTTPS and secure production database credentials.

Configure email delivery before relying on the password-reset feature in a real environment.

Keep uploaded files and database credentials protected.

📄 License

This project is intended for educational and academic use.

👨‍💻 Project

College Management System (CMS)

A role-based academic management platform developed as a Software Engineering project.
