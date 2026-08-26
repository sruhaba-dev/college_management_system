<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$base = '..';
$page_title = 'Assign Teachers to Courses';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'assign') {
    verify_csrf();
    $teacherId = (int)($_POST['teacher_id'] ?? 0);
    $courseId  = (int)($_POST['course_id'] ?? 0);
    $sessionId = (int)($_POST['session_id'] ?? 0) ?: null;

    if ($teacherId <= 0 || $courseId <= 0) {
        set_flash('error', 'Please select both teacher and course.');
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO teacher_courses (teacher_id, course_id, session_id) VALUES (?,?,?)");
            $stmt->execute([$teacherId, $courseId, $sessionId]);
            set_flash('success', 'Teacher assigned to course.');
            log_activity($pdo, current_user_id(), 'ASSIGN_TEACHER', "Assigned teacher $teacherId to course $courseId");
        } catch (PDOException $e) {
            set_flash('error', 'This teacher is already assigned to that course for the selected session.');
        }
    }
    redirect('assign_courses.php');
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM teacher_courses WHERE id=?")->execute([(int)$_GET['delete']]);
    set_flash('success', 'Assignment removed.');
    redirect('assign_courses.php');
}

$teachers = $pdo->query("SELECT id, name, employee_id FROM teachers ORDER BY name")->fetchAll();
$courses = $pdo->query("SELECT id, code, title FROM courses ORDER BY code")->fetchAll();
$sessionsList = $pdo->query("SELECT id, name FROM academic_sessions ORDER BY start_date DESC")->fetchAll();

$assignments = $pdo->query(
    "SELECT tc.id, t.name AS teacher_name, t.employee_id, c.code, c.title, s.name AS session_name
     FROM teacher_courses tc
     JOIN teachers t ON t.id = tc.teacher_id
     JOIN courses c ON c.id = tc.course_id
     LEFT JOIN academic_sessions s ON s.id = tc.session_id
     ORDER BY tc.id DESC"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">New Assignment</div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="assign">
          <div class="mb-2"><label class="form-label">Teacher</label>
            <select name="teacher_id" class="form-select" required>
              <option value="">Select teacher</option>
              <?php foreach ($teachers as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?> (<?= e($t['employee_id']) ?>)</option><?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Course</label>
            <select name="course_id" class="form-select" required>
              <option value="">Select course</option>
              <?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['code']) ?> - <?= e($c['title']) ?></option><?php endforeach; ?>
            </select></div>
          <div class="mb-3"><label class="form-label">Academic Session</label>
            <select name="session_id" class="form-select">
              <option value="">—</option>
              <?php foreach ($sessionsList as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
            </select></div>
          <button class="btn btn-primary w-100"><i class="fa-solid fa-link me-1"></i> Assign</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Current Assignments (<?= count($assignments) ?>)</div>
      <div class="card-body table-responsive">
        <table class="table table-hover">
          <thead><tr><th>Teacher</th><th>Course</th><th>Session</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($assignments as $a): ?>
            <tr>
              <td><?= e($a['teacher_name']) ?> <span class="text-muted small">(<?= e($a['employee_id']) ?>)</span></td>
              <td><?= e($a['code']) ?> - <?= e($a['title']) ?></td>
              <td><?= e($a['session_name'] ?? '-') ?></td>
              <td><a href="?delete=<?= (int)$a['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Remove this assignment?"><i class="fa-solid fa-trash"></i></a></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$assignments): ?><tr><td colspan="4" class="text-center text-muted py-4">No assignments yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
