<?php
require_once __DIR__ . '/../config/config.php';
require_role('teacher');
$base = '..';
$page_title = 'My Courses';

$teacherId = $_SESSION['profile_id'];

$courses = $pdo->prepare(
    "SELECT c.*, d.name AS dept_name,
     (SELECT COUNT(*) FROM enrollments en WHERE en.course_id = c.id) AS student_count
     FROM teacher_courses tc
     JOIN courses c ON c.id = tc.course_id
     LEFT JOIN departments d ON d.id = c.department_id
     WHERE tc.teacher_id = ? ORDER BY c.code"
);
$courses->execute([$teacherId]);
$courses = $courses->fetchAll();

$viewCourseId = (int)($_GET['view'] ?? 0);
$viewStudents = [];
if ($viewCourseId) {
    $vs = $pdo->prepare(
        "SELECT s.* FROM enrollments en JOIN students s ON s.id = en.student_id
         WHERE en.course_id = ? ORDER BY s.name"
    );
    $vs->execute([$viewCourseId]);
    $viewStudents = $vs->fetchAll();
}

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <?php foreach ($courses as $c): ?>
    <div class="col-md-6 col-lg-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="badge bg-primary mb-2"><?= e($c['code']) ?></span>
          <h6 class="fw-bold"><?= e($c['title']) ?></h6>
          <div class="text-muted small mb-2"><?= e($c['dept_name'] ?? '-') ?> &middot; <?= (int)$c['credit_hours'] ?> credit hours</div>
          <div class="d-flex justify-content-between align-items-center">
            <span class="badge bg-secondary"><i class="fa-solid fa-user-graduate me-1"></i><?= (int)$c['student_count'] ?> students</span>
            <a href="?view=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-primary">View Students</a>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (!$courses): ?>
    <div class="col-12"><div class="card"><div class="card-body text-center text-muted py-5">No courses assigned yet. Please contact the administrator.</div></div></div>
  <?php endif; ?>
</div>

<?php if ($viewCourseId): ?>
<div class="card mt-4">
  <div class="card-header">Enrolled Students (<?= count($viewStudents) ?>)</div>
  <div class="card-body table-responsive">
    <table class="table table-hover">
      <thead><tr><th>Roll No</th><th>Name</th><th>Email</th><th>Phone</th></tr></thead>
      <tbody>
      <?php foreach ($viewStudents as $s): ?>
        <tr><td><?= e($s['roll_no']) ?></td><td><?= e($s['name']) ?></td><td><?= e($s['email']) ?></td><td><?= e($s['phone'] ?: '-') ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$viewStudents): ?><tr><td colspan="4" class="text-center text-muted py-4">No students enrolled in this course yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php require BASE_PATH . '/includes/footer.php'; ?>
