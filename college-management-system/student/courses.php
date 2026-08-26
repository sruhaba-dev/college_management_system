<?php
require_once __DIR__ . '/../config/config.php';
require_role('student');
$base = '..';
$page_title = 'My Courses';

$studentId = $_SESSION['profile_id'];

$courses = $pdo->prepare(
    "SELECT c.*, d.name AS dept_name, t.name AS teacher_name
     FROM enrollments en
     JOIN courses c ON c.id = en.course_id
     LEFT JOIN departments d ON d.id = c.department_id
     LEFT JOIN teacher_courses tc ON tc.course_id = c.id
     LEFT JOIN teachers t ON t.id = tc.teacher_id
     WHERE en.student_id = ?
     GROUP BY c.id
     ORDER BY c.code"
);
$courses->execute([$studentId]);
$courses = $courses->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <?php foreach ($courses as $c): ?>
    <div class="col-md-6 col-lg-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="badge bg-primary mb-2"><?= e($c['code']) ?></span>
          <h6 class="fw-bold"><?= e($c['title']) ?></h6>
          <div class="text-muted small mb-1"><?= e($c['dept_name'] ?? '-') ?> &middot; <?= (int)$c['credit_hours'] ?> credit hours</div>
          <div class="text-muted small"><i class="fa-solid fa-chalkboard-user me-1"></i><?= e($c['teacher_name'] ?? 'Not assigned yet') ?></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (!$courses): ?>
    <div class="col-12"><div class="card"><div class="card-body text-center text-muted py-5">You are not enrolled in any courses yet.</div></div></div>
  <?php endif; ?>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
