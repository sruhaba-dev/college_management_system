<?php
require_once __DIR__ . '/../config/config.php';
require_role('teacher');
$base = '..';
$page_title = 'Reports';

$teacherId = $_SESSION['profile_id'];

$courses = $pdo->prepare(
    "SELECT c.id, c.code, c.title FROM teacher_courses tc JOIN courses c ON c.id = tc.course_id
     WHERE tc.teacher_id = ? ORDER BY c.code"
);
$courses->execute([$teacherId]);
$courses = $courses->fetchAll();
$courseIds = array_column($courses, 'id');

$courseId = (int)($_GET['course_id'] ?? 0);
$reportType = clean($_GET['type'] ?? 'attendance');
$ownsCourse = in_array($courseId, $courseIds, true);

$attendanceReport = [];
$marksReport = [];

if ($ownsCourse) {
    if ($reportType === 'attendance') {
        $stmt = $pdo->prepare(
            "SELECT s.roll_no, s.name,
              SUM(a.status='present') AS present_count,
              SUM(a.status='late') AS late_count,
              SUM(a.status='absent') AS absent_count,
              COUNT(a.id) AS total
             FROM enrollments en
             JOIN students s ON s.id = en.student_id
             LEFT JOIN attendance a ON a.student_id = s.id AND a.course_id = en.course_id
             WHERE en.course_id = ? GROUP BY s.id ORDER BY s.name"
        );
        $stmt->execute([$courseId]);
        $attendanceReport = $stmt->fetchAll();
    } else {
        $stmt = $pdo->prepare(
            "SELECT s.roll_no, s.name, m.assignment_marks, m.midterm_marks, m.final_marks, m.total_marks, m.grade
             FROM enrollments en JOIN students s ON s.id = en.student_id
             LEFT JOIN marks m ON m.student_id = s.id AND m.course_id = en.course_id
             WHERE en.course_id = ? ORDER BY s.name"
        );
        $stmt->execute([$courseId]);
        $marksReport = $stmt->fetchAll();
    }
}

require BASE_PATH . '/includes/header.php';
?>
<div class="card mb-3">
  <div class="card-body">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-6">
        <label class="form-label">Course</label>
        <select name="course_id" class="form-select" onchange="this.form.submit()">
          <option value="">Select course</option>
          <?php foreach ($courses as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $courseId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['code']) ?> - <?= e($c['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Report Type</label>
        <select name="type" class="form-select" onchange="this.form.submit()">
          <option value="attendance" <?= $reportType === 'attendance' ? 'selected' : '' ?>>Attendance Report</option>
          <option value="marks" <?= $reportType === 'marks' ? 'selected' : '' ?>>Marks Report</option>
        </select>
      </div>
      <div class="col-md-2"><button class="btn btn-outline-primary w-100" onclick="window.print()" type="button"><i class="fa-solid fa-print"></i></button></div>
    </form>
  </div>
</div>

<?php if ($ownsCourse && $reportType === 'attendance'): ?>
<div class="card">
  <div class="card-header">Attendance Report</div>
  <div class="card-body table-responsive">
    <table class="table table-hover">
      <thead><tr><th>Roll No</th><th>Name</th><th>Present</th><th>Late</th><th>Absent</th><th>Attendance %</th></tr></thead>
      <tbody>
      <?php foreach ($attendanceReport as $r):
        $pct = $r['total'] > 0 ? round(($r['present_count'] / $r['total']) * 100) : 0; ?>
        <tr>
          <td><?= e($r['roll_no']) ?></td><td><?= e($r['name']) ?></td>
          <td><?= (int)$r['present_count'] ?></td><td><?= (int)$r['late_count'] ?></td><td><?= (int)$r['absent_count'] ?></td>
          <td><span class="badge <?= $pct < 75 ? 'bg-danger' : 'bg-success' ?>"><?= $pct ?>%</span></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$attendanceReport): ?><tr><td colspan="6" class="text-center text-muted py-4">No data.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php elseif ($ownsCourse && $reportType === 'marks'): ?>
<div class="card">
  <div class="card-header">Marks Report</div>
  <div class="card-body table-responsive">
    <table class="table table-hover">
      <thead><tr><th>Roll No</th><th>Name</th><th>Assignment</th><th>Midterm</th><th>Final</th><th>Total</th><th>Grade</th></tr></thead>
      <tbody>
      <?php foreach ($marksReport as $r): ?>
        <tr>
          <td><?= e($r['roll_no']) ?></td><td><?= e($r['name']) ?></td>
          <td><?= e($r['assignment_marks'] ?? '-') ?></td><td><?= e($r['midterm_marks'] ?? '-') ?></td>
          <td><?= e($r['final_marks'] ?? '-') ?></td><td><?= e($r['total_marks'] ?? '-') ?></td>
          <td><?= $r['grade'] ? '<span class="badge bg-primary">'.e($r['grade']).'</span>' : '-' ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$marksReport): ?><tr><td colspan="7" class="text-center text-muted py-4">No data.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php require BASE_PATH . '/includes/footer.php'; ?>
