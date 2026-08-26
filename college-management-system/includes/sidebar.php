<?php
$role = current_role();
$current_page = basename($_SERVER['PHP_SELF']);

/** Helper to print an active class */
function nav_active(string $file, string $current): string
{
    return $file === $current ? 'active' : '';
}

$menus = [
    'admin' => [
        ['dashboard.php', 'fa-gauge-high', 'Dashboard'],
        ['__section', 'Academics'],
        ['students.php', 'fa-user-graduate', 'Students'],
        ['teachers.php', 'fa-chalkboard-user', 'Teachers'],
        ['departments.php', 'fa-building-columns', 'Departments'],
        ['programs.php', 'fa-diagram-project', 'Programs'],
        ['courses.php', 'fa-book', 'Courses'],
        ['semesters.php', 'fa-calendar-days', 'Semesters'],
        ['sessions.php', 'fa-calendar', 'Academic Sessions'],
        ['classrooms.php', 'fa-door-open', 'Classrooms'],
        ['assign_courses.php', 'fa-link', 'Assign Teachers'],
        ['enrollments.php', 'fa-user-plus', 'Enroll Students'],
        ['timetable.php', 'fa-table', 'Timetable'],
        ['__section', 'Finance & Library'],
        ['fees.php', 'fa-money-bill', 'Fees Overview'],
        ['__section', 'Communication'],
        ['notices.php', 'fa-bullhorn', 'Notices'],
        ['users.php', 'fa-users-gear', 'User Accounts'],
        ['activity_logs.php', 'fa-clock-rotate-left', 'Activity Logs'],
        ['reports.php', 'fa-chart-column', 'Reports'],
    ],
    'teacher' => [
        ['dashboard.php', 'fa-gauge-high', 'Dashboard'],
        ['courses.php', 'fa-book', 'My Courses'],
        ['attendance.php', 'fa-clipboard-check', 'Attendance'],
        ['marks.php', 'fa-square-poll-vertical', 'Marks Entry'],
        ['assignments.php', 'fa-file-lines', 'Assignments'],
        ['materials.php', 'fa-folder-open', 'Study Materials'],
        ['timetable.php', 'fa-table', 'Timetable'],
        ['announcements.php', 'fa-bullhorn', 'Announcements'],
        ['reports.php', 'fa-chart-column', 'Reports'],
        ['profile.php', 'fa-user', 'My Profile'],
    ],
    'student' => [
        ['dashboard.php', 'fa-gauge-high', 'Dashboard'],
        ['courses.php', 'fa-book', 'My Courses'],
        ['timetable.php', 'fa-table', 'Timetable'],
        ['attendance.php', 'fa-clipboard-check', 'Attendance'],
        ['results.php', 'fa-square-poll-vertical', 'Marks & Results'],
        ['assignments.php', 'fa-file-lines', 'Assignments'],
        ['fees.php', 'fa-money-bill', 'Fees'],
        ['library.php', 'fa-book-open', 'Library'],
        ['notices.php', 'fa-bullhorn', 'Announcements'],
        ['profile.php', 'fa-user', 'My Profile'],
    ],
    'accountant' => [
        ['dashboard.php', 'fa-gauge-high', 'Dashboard'],
        ['fee_structures.php', 'fa-sliders', 'Fee Structures'],
        ['challans.php', 'fa-file-invoice', 'Generate Challan'],
        ['payments.php', 'fa-money-bill-transfer', 'Record Payment'],
        ['pending_fees.php', 'fa-hourglass-half', 'Pending Fees'],
        ['paid_fees.php', 'fa-circle-check', 'Paid Fees'],
        ['students.php', 'fa-magnifying-glass', 'Search Students'],
        ['reports.php', 'fa-chart-column', 'Fee Reports'],
        ['profile.php', 'fa-user', 'My Profile'],
    ],
    'librarian' => [
        ['dashboard.php', 'fa-gauge-high', 'Dashboard'],
        ['books.php', 'fa-book', 'Manage Books'],
        ['categories.php', 'fa-tags', 'Book Categories'],
        ['issue_book.php', 'fa-right-from-bracket', 'Issue Book'],
        ['return_book.php', 'fa-rotate-left', 'Return Book'],
        ['overdue.php', 'fa-triangle-exclamation', 'Overdue Books'],
        ['history.php', 'fa-clock-rotate-left', 'Borrowing History'],
        ['profile.php', 'fa-user', 'My Profile'],
    ],
];

$items = $menus[$role] ?? [];
?>
<div class="sidebar">
  <div class="brand">
    <i class="fa-solid fa-graduation-cap"></i>
    <span><?= e(APP_NAME) ?></span>
  </div>
  <nav class="nav flex-column py-2">
    <?php foreach ($items as $item): ?>
      <?php if ($item[0] === '__section'): ?>
        <div class="nav-section-title"><?= e($item[1]) ?></div>
      <?php else: [$file, $icon, $label] = $item; ?>
        <a class="nav-link <?= nav_active($file, $current_page) ?>" href="<?= $base ?>/<?= $role ?>/<?= $file ?>">
          <i class="fa-solid <?= $icon ?>"></i> <span><?= e($label) ?></span>
        </a>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>
</div>
