<?php
require_once __DIR__ . '/../config/config.php';
require_role('teacher');
$base = '..';
$page_title = 'Marks Entry';

$teacherId = $_SESSION['profile_id'];

$courses = $pdo->prepare(
    "SELECT c.id, c.code, c.title FROM teacher_courses tc JOIN courses c ON c.id = tc.course_id
     WHERE tc.teacher_id = ? ORDER BY c.code"
);
$courses->execute([$teacherId]);
$courses = $courses->fetchAll();

$courseId = (int)($_GET['course_id'] ?? ($_POST['course_id'] ?? 0));

$ownsCourse = false;
foreach ($courses as $c) {
    if ((int)$c['id'] === $courseId) { $ownsCourse = true; break; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save' && $ownsCourse) {
    verify_csrf();
    $assignmentM = $_POST['assignment_marks'] ?? [];
    $midterm = $_POST['midterm_marks'] ?? [];
    $final = $_POST['final_marks'] ?? [];

    $stmt = $pdo->prepare(
        "INSERT INTO marks (student_id, course_id, assignment_marks, midterm_marks, final_marks, grade, grade_point)
         VALUES (?,?,?,?,?,?,?)
         ON DUPLICATE KEY UPDATE assignment_marks=VALUES(assignment_marks), midterm_marks=VALUES(midterm_marks),
         final_marks=VALUES(final_marks), grade=VALUES(grade), grade_point=VALUES(grade_point)"
    );
    foreach ($assignmentM as $studentId => $aVal) {
        $a = (float)$aVal;
        $m = (float)($midterm[$studentId] ?? 0);
        $f = (float)($final[$studentId] ?? 0);
        $total = $a + $m + $f;
        [$grade, $gp] = calculate_grade($total);
        $stmt->execute([(int)$studentId, $courseId, $a, $m, $f, $grade, $gp]);
    }
    set_flash('success', 'Marks saved successfully.');
    redirect("marks.php?course_id=$courseId");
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

    $ex = $pdo->prepare("SELECT * FROM marks WHERE course_id = ?");
    $ex->execute([$courseId]);
    foreach ($ex->fetchAll() as $row) {
        $existing[$row['student_id']] = $row;
    }
}

require BASE_PATH . '/includes/header.php';
?>
<div class="card mb-3">
  <div class="card-body">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-8">
        <label class="form-label">Course</label>
        <select name="course_id" class="form-select" onchange="this.form.submit()">
          <option value="">Select course</option>
          <?php foreach ($courses as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $courseId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['code']) ?> - <?= e($c['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>
  </div>
</div>

<?php if ($courseId && $ownsCourse): ?>
<div class="card">
  <div class="card-header">Enter Marks (Assignment /20, Midterm /30, Final /50)</div>
  <div class="card-body">
    <?php if (!$students): ?>
      <p class="text-muted mb-0">No students enrolled in this course.</p>
    <?php else: ?>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="course_id" value="<?= (int)$courseId ?>">
        <div class="table-responsive">
        <table class="table">
          <thead><tr><th>Roll No</th><th>Name</th><th style="width:110px;">Assignment</th><th style="width:110px;">Midterm</th><th style="width:110px;">Final</th><th>Total</th><th>Grade</th></tr></thead>
          <tbody>
          <?php foreach ($students as $s):
            $row = $existing[$s['id']] ?? null; ?>
            <tr>
              <td><?= e($s['roll_no']) ?></td>
              <td><?= e($s['name']) ?></td>
              <td><input type="number" step="0.01" min="0" max="20" name="assignment_marks[<?= (int)$s['id'] ?>]" class="form-control form-control-sm" value="<?= e($row['assignment_marks'] ?? 0) ?>"></td>
              <td><input type="number" step="0.01" min="0" max="30" name="midterm_marks[<?= (int)$s['id'] ?>]" class="form-control form-control-sm" value="<?= e($row['midterm_marks'] ?? 0) ?>"></td>
              <td><input type="number" step="0.01" min="0" max="50" name="final_marks[<?= (int)$s['id'] ?>]" class="form-control form-control-sm" value="<?= e($row['final_marks'] ?? 0) ?>"></td>
              <td><?= $row ? e($row['total_marks']) : '-' ?></td>
              <td><?= $row ? '<span class="badge bg-primary">'.e($row['grade']).'</span>' : '-' ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
        <button class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i> Save Marks</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php elseif ($courseId && !$ownsCourse): ?>
  <div class="alert alert-danger">You are not assigned to that course.</div>
<?php endif; ?>
<?php require BASE_PATH . '/includes/footer.php'; ?>
