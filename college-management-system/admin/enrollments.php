<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$base = '..';
$page_title = 'Enroll Students in Courses';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'enroll') {
    verify_csrf();
    $studentId = (int)($_POST['student_id'] ?? 0);
    $courseId  = (int)($_POST['course_id'] ?? 0);
    $sessionId = (int)($_POST['session_id'] ?? 0) ?: null;

    if ($studentId <= 0 || $courseId <= 0) {
        set_flash('error', 'Please select both student and course.');
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO enrollments (student_id, course_id, session_id) VALUES (?,?,?)");
            $stmt->execute([$studentId, $courseId, $sessionId]);
            set_flash('success', 'Student enrolled successfully.');
            log_activity($pdo, current_user_id(), 'ENROLL_STUDENT', "Enrolled student $studentId in course $courseId");
        } catch (PDOException $e) {
            set_flash('error', 'This student is already enrolled in that course for the selected session.');
        }
    }
    redirect('enrollments.php');
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM enrollments WHERE id=?")->execute([(int)$_GET['delete']]);
    set_flash('success', 'Enrollment removed.');
    redirect('enrollments.php');
}

$students = $pdo->query("SELECT id, name, roll_no FROM students ORDER BY name")->fetchAll();
$courses = $pdo->query("SELECT id, code, title FROM courses ORDER BY code")->fetchAll();
$sessionsList = $pdo->query("SELECT id, name FROM academic_sessions ORDER BY start_date DESC")->fetchAll();

$enrollments = $pdo->query(
    "SELECT en.id, s.name AS student_name, s.roll_no, c.code, c.title, ses.name AS session_name
     FROM enrollments en
     JOIN students s ON s.id = en.student_id
     JOIN courses c ON c.id = en.course_id
     LEFT JOIN academic_sessions ses ON ses.id = en.session_id
     ORDER BY en.id DESC"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">New Enrollment</div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="enroll">
          <div class="mb-2"><label class="form-label">Student</label>
            <select name="student_id" class="form-select" required>
              <option value="">Select student</option>
              <?php foreach ($students as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?> (<?= e($s['roll_no']) ?>)</option><?php endforeach; ?>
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
          <button class="btn btn-primary w-100"><i class="fa-solid fa-user-plus me-1"></i> Enroll</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>Current Enrollments (<?= count($enrollments) ?>)</span>
        <input type="text" class="form-control form-control-sm w-auto" placeholder="Search..." data-table-search="#enrollTable">
      </div>
      <div class="card-body table-responsive">
        <table class="table table-hover" id="enrollTable">
          <thead><tr><th>Student</th><th>Course</th><th>Session</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($enrollments as $en): ?>
            <tr>
              <td><?= e($en['student_name']) ?> <span class="text-muted small">(<?= e($en['roll_no']) ?>)</span></td>
              <td><?= e($en['code']) ?> - <?= e($en['title']) ?></td>
              <td><?= e($en['session_name'] ?? '-') ?></td>
              <td><a href="?delete=<?= (int)$en['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Remove this enrollment?"><i class="fa-solid fa-trash"></i></a></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$enrollments): ?><tr><td colspan="4" class="text-center text-muted py-4">No enrollments yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
