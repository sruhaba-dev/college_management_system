-- =====================================================================
-- College Management System (CMS) - Database Schema + Sample Data
-- Engine: MySQL 5.7+ / MariaDB 10.3+
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

CREATE DATABASE IF NOT EXISTS college_management_system
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE college_management_system;

-- ---------------------------------------------------------------------
-- USERS (central auth table for all roles)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','teacher','student','accountant','librarian') NOT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    reset_token VARCHAR(100) DEFAULT NULL,
    reset_expires DATETIME DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- DEPARTMENTS / PROGRAMS / SESSIONS / SEMESTERS
-- ---------------------------------------------------------------------
CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) NOT NULL UNIQUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE programs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    department_id INT NOT NULL,
    duration_years INT NOT NULL DEFAULT 4,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE academic_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_current TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE semesters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    program_id INT NOT NULL,
    session_id INT NOT NULL,
    semester_number INT NOT NULL DEFAULT 1,
    FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE CASCADE,
    FOREIGN KEY (session_id) REFERENCES academic_sessions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE classrooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_no VARCHAR(20) NOT NULL,
    building VARCHAR(50) DEFAULT NULL,
    capacity INT DEFAULT 40
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- COURSES
-- ---------------------------------------------------------------------
CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    title VARCHAR(150) NOT NULL,
    credit_hours INT NOT NULL DEFAULT 3,
    department_id INT NOT NULL,
    semester_id INT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE,
    FOREIGN KEY (semester_id) REFERENCES semesters(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- ROLE PROFILE TABLES (linked 1-1 with users)
-- ---------------------------------------------------------------------
CREATE TABLE teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    employee_id VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    department_id INT DEFAULT NULL,
    designation VARCHAR(50) DEFAULT NULL,
    qualification VARCHAR(150) DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    photo VARCHAR(255) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    roll_no VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    department_id INT DEFAULT NULL,
    program_id INT DEFAULT NULL,
    semester_id INT DEFAULT NULL,
    session_id INT DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    dob DATE DEFAULT NULL,
    gender ENUM('Male','Female','Other') DEFAULT NULL,
    photo VARCHAR(255) DEFAULT NULL,
    guardian_name VARCHAR(100) DEFAULT NULL,
    guardian_phone VARCHAR(20) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
    FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE SET NULL,
    FOREIGN KEY (semester_id) REFERENCES semesters(id) ON DELETE SET NULL,
    FOREIGN KEY (session_id) REFERENCES academic_sessions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE accountants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE librarians (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- TEACHER <-> COURSE ASSIGNMENT / STUDENT ENROLLMENT
-- ---------------------------------------------------------------------
CREATE TABLE teacher_courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    course_id INT NOT NULL,
    session_id INT DEFAULT NULL,
    UNIQUE KEY uniq_tc (teacher_id, course_id, session_id),
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (session_id) REFERENCES academic_sessions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    session_id INT DEFAULT NULL,
    enrolled_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_enroll (student_id, course_id, session_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (session_id) REFERENCES academic_sessions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- ATTENDANCE
-- ---------------------------------------------------------------------
CREATE TABLE attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('present','absent','late') NOT NULL DEFAULT 'present',
    marked_by INT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_att (student_id, course_id, attendance_date),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- MARKS / RESULTS
-- ---------------------------------------------------------------------
CREATE TABLE marks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    session_id INT DEFAULT NULL,
    assignment_marks DECIMAL(5,2) DEFAULT 0,
    midterm_marks DECIMAL(5,2) DEFAULT 0,
    final_marks DECIMAL(5,2) DEFAULT 0,
    total_marks DECIMAL(5,2) GENERATED ALWAYS AS (assignment_marks + midterm_marks + final_marks) STORED,
    grade VARCHAR(2) DEFAULT NULL,
    grade_point DECIMAL(3,2) DEFAULT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_marks (student_id, course_id, session_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (session_id) REFERENCES academic_sessions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- ASSIGNMENTS / SUBMISSIONS / MATERIALS
-- ---------------------------------------------------------------------
CREATE TABLE assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    teacher_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    due_date DATE DEFAULT NULL,
    file_path VARCHAR(255) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id INT NOT NULL,
    student_id INT NOT NULL,
    file_path VARCHAR(255) DEFAULT NULL,
    submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    grade VARCHAR(10) DEFAULT NULL,
    UNIQUE KEY uniq_sub (assignment_id, student_id),
    FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE materials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    teacher_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    file_path VARCHAR(255) DEFAULT NULL,
    uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- TIMETABLE
-- ---------------------------------------------------------------------
CREATE TABLE timetable (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    teacher_id INT NOT NULL,
    classroom_id INT DEFAULT NULL,
    day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    session_id INT DEFAULT NULL,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    FOREIGN KEY (classroom_id) REFERENCES classrooms(id) ON DELETE SET NULL,
    FOREIGN KEY (session_id) REFERENCES academic_sessions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- FEES / PAYMENTS
-- ---------------------------------------------------------------------
CREATE TABLE fee_structures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    program_id INT DEFAULT NULL,
    semester_id INT DEFAULT NULL,
    title VARCHAR(100) NOT NULL,
    tuition_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    exam_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    library_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    other_charges DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) GENERATED ALWAYS AS (tuition_fee + exam_fee + library_fee + other_charges) STORED,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE SET NULL,
    FOREIGN KEY (semester_id) REFERENCES semesters(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE fees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    fee_structure_id INT DEFAULT NULL,
    session_id INT DEFAULT NULL,
    challan_no VARCHAR(30) NOT NULL UNIQUE,
    amount_due DECIMAL(10,2) NOT NULL DEFAULT 0,
    amount_paid DECIMAL(10,2) NOT NULL DEFAULT 0,
    status ENUM('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid',
    due_date DATE DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (fee_structure_id) REFERENCES fee_structures(id) ON DELETE SET NULL,
    FOREIGN KEY (session_id) REFERENCES academic_sessions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fee_id INT NOT NULL,
    student_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    method ENUM('cash','bank_transfer','card','online') NOT NULL DEFAULT 'cash',
    received_by INT DEFAULT NULL,
    receipt_no VARCHAR(30) NOT NULL UNIQUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (fee_id) REFERENCES fees(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- LIBRARY
-- ---------------------------------------------------------------------
CREATE TABLE book_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    author VARCHAR(150) DEFAULT NULL,
    isbn VARCHAR(30) DEFAULT NULL,
    category_id INT DEFAULT NULL,
    quantity INT NOT NULL DEFAULT 1,
    available INT NOT NULL DEFAULT 1,
    shelf_no VARCHAR(20) DEFAULT NULL,
    cover_image VARCHAR(255) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES book_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE book_issues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    student_id INT NOT NULL,
    issue_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE DEFAULT NULL,
    fine DECIMAL(8,2) NOT NULL DEFAULT 0,
    status ENUM('issued','returned') NOT NULL DEFAULT 'issued',
    issued_by INT DEFAULT NULL,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- NOTICES / ACTIVITY LOGS
-- ---------------------------------------------------------------------
CREATE TABLE notices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    posted_by INT DEFAULT NULL,
    role_target ENUM('all','admin','teacher','student','accountant','librarian') NOT NULL DEFAULT 'all',
    course_id INT DEFAULT NULL,
    is_important TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (posted_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    ip_address VARCHAR(50) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- SAMPLE / DEMO DATA
-- =====================================================================

-- Demo users. Password for ALL demo accounts is:  Passw0rd!
-- Hash below = password_hash('Passw0rd!', PASSWORD_DEFAULT)
INSERT INTO users (username, email, password, role) VALUES
('admin',      'admin@cms.edu',      '$2b$10$tqU7uCf6MDakLYQNci9kM.XeCZBEUYKXYaq4QYk82rVNvdWtDTQNm', 'admin'),
('jteacher',   'teacher@cms.edu',    '$2b$10$tqU7uCf6MDakLYQNci9kM.XeCZBEUYKXYaq4QYk82rVNvdWtDTQNm', 'teacher'),
('ssmith',     'teacher2@cms.edu',   '$2b$10$tqU7uCf6MDakLYQNci9kM.XeCZBEUYKXYaq4QYk82rVNvdWtDTQNm', 'teacher'),
('astudent',   'student@cms.edu',    '$2b$10$tqU7uCf6MDakLYQNci9kM.XeCZBEUYKXYaq4QYk82rVNvdWtDTQNm', 'student'),
('bstudent',   'student2@cms.edu',   '$2b$10$tqU7uCf6MDakLYQNci9kM.XeCZBEUYKXYaq4QYk82rVNvdWtDTQNm', 'student'),
('cstudent',   'student3@cms.edu',   '$2b$10$tqU7uCf6MDakLYQNci9kM.XeCZBEUYKXYaq4QYk82rVNvdWtDTQNm', 'student'),
('accountant', 'accountant@cms.edu', '$2b$10$tqU7uCf6MDakLYQNci9kM.XeCZBEUYKXYaq4QYk82rVNvdWtDTQNm', 'accountant'),
('librarian',  'librarian@cms.edu',  '$2b$10$tqU7uCf6MDakLYQNci9kM.XeCZBEUYKXYaq4QYk82rVNvdWtDTQNm', 'librarian');

INSERT INTO departments (name, code) VALUES
('Computer Science', 'CS'),
('Electrical Engineering', 'EE'),
('Business Administration', 'BBA');

INSERT INTO programs (name, department_id, duration_years) VALUES
('BS Computer Science', 1, 4),
('BS Electrical Engineering', 2, 4),
('BBA Honors', 3, 4);

INSERT INTO academic_sessions (name, start_date, end_date, is_current) VALUES
('Fall 2025', '2025-09-01', '2026-01-31', 1),
('Spring 2026', '2026-02-01', '2026-06-30', 0);

INSERT INTO semesters (name, program_id, session_id, semester_number) VALUES
('CS - Semester 1', 1, 1, 1),
('CS - Semester 3', 1, 1, 3),
('EE - Semester 1', 2, 1, 1),
('BBA - Semester 1', 3, 1, 1);

INSERT INTO classrooms (room_no, building, capacity) VALUES
('101', 'Main Block', 50),
('202', 'Main Block', 40),
('Lab-1', 'CS Block', 30);

INSERT INTO courses (code, title, credit_hours, department_id, semester_id) VALUES
('CS101', 'Introduction to Programming', 3, 1, 1),
('CS102', 'Discrete Mathematics', 3, 1, 1),
('CS201', 'Data Structures', 3, 1, 2),
('EE101', 'Basic Electrical Circuits', 3, 2, 3),
('BBA101', 'Principles of Management', 3, 3, 4);

INSERT INTO teachers (user_id, employee_id, name, email, phone, department_id, designation, qualification, address) VALUES
(2, 'EMP001', 'John Anderson', 'teacher@cms.edu', '03001234567', 1, 'Assistant Professor', 'PhD Computer Science', 'Karachi'),
(3, 'EMP002', 'Sara Smith', 'teacher2@cms.edu', '03007654321', 1, 'Lecturer', 'MS Computer Science', 'Karachi');

INSERT INTO students (user_id, roll_no, name, email, phone, department_id, program_id, semester_id, session_id, address, dob, gender, guardian_name, guardian_phone) VALUES
(4, 'CS-2025-001', 'Ali Khan', 'student@cms.edu', '03111234567', 1, 1, 1, 1, 'Karachi', '2005-03-14', 'Male', 'Ahmed Khan', '03211234567'),
(5, 'CS-2025-002', 'Bilal Ahmed', 'student2@cms.edu', '03112345678', 1, 1, 1, 1, 'Karachi', '2005-07-22', 'Male', 'Nasir Ahmed', '03212345678'),
(6, 'CS-2025-003', 'Ayesha Noor', 'student3@cms.edu', '03113456789', 1, 1, 1, 1, 'Karachi', '2005-11-02', 'Female', 'Noor Elahi', '03213456789');

INSERT INTO accountants (user_id, name, email, phone) VALUES
(7, 'Fatima Raza', 'accountant@cms.edu', '03211112222');

INSERT INTO librarians (user_id, name, email, phone) VALUES
(8, 'Usman Tariq', 'librarian@cms.edu', '03219998888');

INSERT INTO teacher_courses (teacher_id, course_id, session_id) VALUES
(1, 1, 1),
(1, 2, 1),
(2, 3, 1);

INSERT INTO enrollments (student_id, course_id, session_id) VALUES
(1, 1, 1), (1, 2, 1),
(2, 1, 1), (2, 2, 1),
(3, 1, 1), (3, 2, 1);

INSERT INTO attendance (student_id, course_id, attendance_date, status, marked_by) VALUES
(1, 1, '2026-08-03', 'present', 1),
(1, 1, '2026-08-04', 'present', 1),
(1, 1, '2026-08-05', 'absent', 1),
(2, 1, '2026-08-03', 'present', 1),
(2, 1, '2026-08-04', 'late', 1),
(3, 1, '2026-08-03', 'present', 1);

INSERT INTO marks (student_id, course_id, session_id, assignment_marks, midterm_marks, final_marks, grade, grade_point) VALUES
(1, 1, 1, 18, 22, 45, 'A', 4.00),
(2, 1, 1, 15, 18, 38, 'B', 3.00),
(3, 1, 1, 19, 24, 48, 'A', 4.00);

INSERT INTO assignments (course_id, teacher_id, title, description, due_date) VALUES
(1, 1, 'Assignment 1: Variables & Loops', 'Write basic programs demonstrating variables, conditions, and loops.', '2026-08-25');

INSERT INTO timetable (course_id, teacher_id, classroom_id, day_of_week, start_time, end_time, session_id) VALUES
(1, 1, 1, 'Monday', '09:00:00', '10:30:00', 1),
(2, 1, 2, 'Wednesday', '11:00:00', '12:30:00', 1),
(3, 2, 3, 'Tuesday', '09:00:00', '10:30:00', 1);

INSERT INTO fee_structures (program_id, semester_id, title, tuition_fee, exam_fee, library_fee, other_charges) VALUES
(1, 1, 'CS Semester 1 Fee', 45000, 3000, 1000, 1000);

INSERT INTO fees (student_id, fee_structure_id, session_id, challan_no, amount_due, amount_paid, status, due_date) VALUES
(1, 1, 1, 'CH-2025-0001', 50000, 50000, 'paid', '2025-09-15'),
(2, 1, 1, 'CH-2025-0002', 50000, 20000, 'partial', '2025-09-15'),
(3, 1, 1, 'CH-2025-0003', 50000, 0, 'unpaid', '2025-09-15');

INSERT INTO payments (fee_id, student_id, amount, payment_date, method, received_by, receipt_no) VALUES
(1, 1, 50000, '2025-09-10', 'bank_transfer', 1, 'RCPT-0001'),
(2, 2, 20000, '2025-09-12', 'cash', 1, 'RCPT-0002');

INSERT INTO book_categories (name) VALUES ('Computer Science'), ('Mathematics'), ('Fiction');

INSERT INTO books (title, author, isbn, category_id, quantity, available, shelf_no) VALUES
('Introduction to Algorithms', 'Cormen, Leiserson, Rivest', '9780262033848', 1, 5, 4, 'A1'),
('Clean Code', 'Robert C. Martin', '9780132350884', 1, 3, 3, 'A2'),
('Calculus Made Easy', 'Silvanus Thompson', '9781614277619', 2, 2, 2, 'B1');

INSERT INTO book_issues (book_id, student_id, issue_date, due_date, return_date, fine, status, issued_by) VALUES
(1, 1, '2026-07-20', '2026-08-03', NULL, 0, 'issued', 1);

INSERT INTO notices (title, content, posted_by, role_target, is_important) VALUES
('Welcome to Fall 2025 Semester', 'Classes begin from September 1st, 2025. Please check your timetable.', 1, 'all', 1),
('Library Timings Updated', 'The library will now remain open until 8 PM on weekdays.', 1, 'all', 0);

INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES
(1, 'LOGIN', 'Admin logged in', '127.0.0.1');
