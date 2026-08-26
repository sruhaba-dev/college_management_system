<?php
require_once __DIR__ . '/../config/config.php';
require_role('teacher');
$base = '..';
$page_title = 'Mark Attendance';

$teacherId = $_SESSION['profile_id'];

$courses = $pdo->prepare(
    "SELECT c.id, c.code, c.title FROM teacher_courses tc JOIN courses c ON c.id = tc.course_id
     WHERE tc.teacher_id = ? ORDER BY c.code"
);
$courses->execute([$teacherId]);
$courses = $courses->fetchAll();

$courseId = (int)($_GET['course_id'] ?? ($_POST['course_id'] ?? 0));
$date = clean($_GET['date'] ?? ($_POST['date'] ?? date('Y-m-d')));

// Security check: ensure this teacher actually teaches the selected course.
$ownsCourse = false;
foreach ($courses as $c) {
    if ((int)$c['id'] === $courseId) { $ownsCourse = true; break; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save' && $ownsCourse) {
    verify_csrf();
    $statuses = $_POST['status'] ?? [];
    $stmt = $pdo->prepare(
        "INSERT INTO attendance (student_id, course_id, attendance_date, status, marked_by)
         VALUES (?,?,?,?,?)
         ON DUPLICATE KEY UPDATE status = VALUES(status), marked_by = VALUES(marked_by)"
    );
    foreach ($statuses as $studentId => $status) {
        if (!in_array($status, ['present','absent','late'], true)) continue;
        $stmt->execute([(int)$studentId, $courseId, $date, $status, current_user_id()]);
    }
    set_flash('success', 'Attendance saved for ' . fmt_date($date) . '.');
    redirect("attendance.php?course_id=$courseId&date=$date");
}

$students = [];
$existing = [];
if ($ownsCourse) {
    $stmt = $pdo->prepare(
        "SELECT s.id, s.roll_no, s.name FROM enrollments en JOIN students s ON s.id = en.student_id
         WHERE en.course_id = ? ORDER BY s.name"
    );
    $stmt->execute([$courseId]);
    $students = $stmt->fetchAll();

    $ex = $pdo->prepare("SELECT student_id, status FROM attendance WHERE course_id = ? AND attendance_date = ?");
    $ex->execute([$courseId, $date]);
    $existing = $ex->fetchAll(PDO::FETCH_KEY_PAIR);
}

require BASE_PATH . '/includes/header.php';
?>
<div class="card mb-3">
  <div class="card-body">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-5">
        <label class="form-label">Course</label>
        <select name="course_id" class="form-select" onchange="this.form.submit()">
          <option value="">Select course</option>
          <?php foreach ($courses as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $courseId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['code']) ?> - <?= e($c['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Date</label>
        <input type="date" name="date" class="form-control" value="<?= e($date) ?>" onchange="this.form.submit()">
      </div>
      <div class="col-md-3">
        <button class="btn btn-outline-primary w-100" type="submit">Load</button>
      </div>
    </form>
  </div>
</div>

<?php if ($courseId && $ownsCourse): ?>
<div class="card">
  <div class="card-header">Mark Attendance &mdash; <?= fmt_date($date) ?> (<?= count($students) ?> students)</div>
  <div class="card-body">
    <?php if (!$students): ?>
      <p class="text-muted mb-0">No students enrolled in this course.</p>
    <?php else: ?>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="course_id" value="<?= (int)$courseId ?>">
        <input type="hidden" name="date" value="<?= e($date) ?>">
        <table class="table">
          <thead><tr><th>Roll No</th><th>Name</th><th class="text-center">Present</th><th class="text-center">Late</th><th class="text-center">Absent</th></tr></thead>
          <tbody>
          <?php foreach ($students as $s):
            $cur = $existing[$s['id']] ?? 'present'; ?>
            <tr>
              <td><?= e($s['roll_no']) ?></td>
              <td><?= e($s['name']) ?></td>
              <td class="text-center"><input type="radio" name="status[<?= (int)$s['id'] ?>]" value="present" <?= $cur === 'present' ? 'checked' : '' ?>></td>
              <td class="text-center"><input type="radio" name="status[<?= (int)$s['id'] ?>]" value="late" <?= $cur === 'late' ? 'checked' : '' ?>></td>
              <td class="text-center"><input type="radio" name="status[<?= (int)$s['id'] ?>]" value="absent" <?= $cur === 'absent' ? 'checked' : '' ?>></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <button class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i> Save Attendance</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php elseif ($courseId && !$ownsCourse): ?>
  <div class="alert alert-danger">You are not assigned to that course.</div>
<?php endif; ?>
<?php require BASE_PATH . '/includes/footer.php'; ?>
