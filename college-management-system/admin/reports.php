<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$base = '..';
$page_title = 'Reports';

$type = clean($_GET['type'] ?? 'student');

$data = [];
$columns = [];

switch ($type) {
    case 'student':
        $columns = ['Roll No', 'Name', 'Department', 'Program', 'Email', 'Phone'];
        $data = $pdo->query(
            "SELECT s.roll_no, s.name, d.name dept, p.name prog, s.email, s.phone
             FROM students s LEFT JOIN departments d ON d.id=s.department_id
             LEFT JOIN programs p ON p.id=s.program_id ORDER BY s.name"
        )->fetchAll(PDO::FETCH_NUM);
        break;
    case 'teacher':
        $columns = ['Employee ID', 'Name', 'Department', 'Designation', 'Email', 'Phone'];
        $data = $pdo->query(
            "SELECT t.employee_id, t.name, d.name dept, t.designation, t.email, t.phone
             FROM teachers t LEFT JOIN departments d ON d.id=t.department_id ORDER BY t.name"
        )->fetchAll(PDO::FETCH_NUM);
        break;
    case 'attendance':
        $columns = ['Student', 'Course', 'Date', 'Status'];
        $data = $pdo->query(
            "SELECT s.name, c.code, a.attendance_date, a.status
             FROM attendance a JOIN students s ON s.id=a.student_id JOIN courses c ON c.id=a.course_id
             ORDER BY a.attendance_date DESC LIMIT 500"
        )->fetchAll(PDO::FETCH_NUM);
        break;
    case 'marks':
        $columns = ['Student', 'Course', 'Assignment', 'Midterm', 'Final', 'Total', 'Grade'];
        $data = $pdo->query(
            "SELECT s.name, c.code, m.assignment_marks, m.midterm_marks, m.final_marks, m.total_marks, m.grade
             FROM marks m JOIN students s ON s.id=m.student_id JOIN courses c ON c.id=m.course_id ORDER BY s.name"
        )->fetchAll(PDO::FETCH_NUM);
        break;
    case 'fee':
        $columns = ['Student', 'Challan#', 'Due', 'Paid', 'Status', 'Due Date'];
        $data = $pdo->query(
            "SELECT s.name, f.challan_no, f.amount_due, f.amount_paid, f.status, f.due_date
             FROM fees f JOIN students s ON s.id=f.student_id ORDER BY f.created_at DESC"
        )->fetchAll(PDO::FETCH_NUM);
        break;
    case 'library':
        $columns = ['Book', 'Student', 'Issue Date', 'Due Date', 'Return Date', 'Status', 'Fine'];
        $data = $pdo->query(
            "SELECT b.title, s.name, bi.issue_date, bi.due_date, bi.return_date, bi.status, bi.fine
             FROM book_issues bi JOIN books b ON b.id=bi.book_id JOIN students s ON s.id=bi.student_id
             ORDER BY bi.issue_date DESC"
        )->fetchAll(PDO::FETCH_NUM);
        break;
}

$reportTypes = [
    'student'    => ['Student Report', 'fa-user-graduate'],
    'teacher'    => ['Teacher Report', 'fa-chalkboard-user'],
    'attendance' => ['Attendance Report', 'fa-clipboard-check'],
    'marks'      => ['Marks Report', 'fa-square-poll-vertical'],
    'fee'        => ['Fee Report', 'fa-money-bill'],
    'library'    => ['Library Report', 'fa-book'],
];

require BASE_PATH . '/includes/header.php';
?>
<div class="d-flex flex-wrap gap-2 mb-3">
  <?php foreach ($reportTypes as $key => [$label, $icon]): ?>
    <a href="?type=<?= $key ?>" class="btn btn-sm <?= $type === $key ? 'btn-primary' : 'btn-outline-primary' ?>">
      <i class="fa-solid <?= $icon ?> me-1"></i><?= $label ?>
    </a>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><?= e($reportTypes[$type][0] ?? 'Report') ?> (<?= count($data) ?> records)</span>
    <button class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print</button>
  </div>
  <div class="card-body table-responsive">
    <table class="table table-hover table-sm">
      <thead><tr><?php foreach ($columns as $c): ?><th><?= e($c) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
        <?php foreach ($data as $row): ?>
          <tr><?php foreach ($row as $val): ?><td><?= e($val) ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
        <?php if (!$data): ?><tr><td colspan="<?= count($columns) ?: 1 ?>" class="text-center text-muted py-4">No data available for this report.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
