<?php
require_once __DIR__ . '/../config/config.php';
require_role('student');
$base = '..';
$page_title = 'Marks & Results';

$studentId = $_SESSION['profile_id'];

$results = $pdo->prepare(
    "SELECT c.code, c.title, c.credit_hours, m.assignment_marks, m.midterm_marks, m.final_marks,
            m.total_marks, m.grade, m.grade_point
     FROM enrollments en
     JOIN courses c ON c.id = en.course_id
     LEFT JOIN marks m ON m.student_id = en.student_id AND m.course_id = c.id
     WHERE en.student_id = ? ORDER BY c.code"
);
$results->execute([$studentId]);
$results = $results->fetchAll();

$totalCredits = 0;
$qualityPoints = 0;
foreach ($results as $r) {
    if ($r['grade_point'] !== null) {
        $totalCredits += $r['credit_hours'];
        $qualityPoints += $r['grade_point'] * $r['credit_hours'];
    }
}
$cgpa = $totalCredits > 0 ? round($qualityPoints / $totalCredits, 2) : 0.0;

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3 mb-3">
  <div class="col-md-4">
    <div class="stat-card"><div class="stat-icon bg-icon-yellow"><i class="fa-solid fa-award"></i></div>
      <div><div class="stat-value"><?= number_format($cgpa, 2) ?></div><div class="stat-label">Current CGPA</div></div></div>
  </div>
  <div class="col-md-4">
    <div class="stat-card"><div class="stat-icon bg-icon-blue"><i class="fa-solid fa-book"></i></div>
      <div><div class="stat-value"><?= count($results) ?></div><div class="stat-label">Courses Evaluated</div></div></div>
  </div>
  <div class="col-md-4">
    <div class="stat-card"><div class="stat-icon bg-icon-green"><i class="fa-solid fa-graduation-cap"></i></div>
      <div><div class="stat-value"><?= (int)$totalCredits ?></div><div class="stat-label">Total Credit Hours</div></div></div>
  </div>
</div>

<div class="card">
  <div class="card-header">Detailed Results</div>
  <div class="card-body table-responsive">
    <table class="table table-hover">
      <thead><tr><th>Course</th><th>Credits</th><th>Assignment</th><th>Midterm</th><th>Final</th><th>Total</th><th>Grade</th><th>GPA</th></tr></thead>
      <tbody>
      <?php foreach ($results as $r): ?>
        <tr>
          <td><?= e($r['code']) ?> - <?= e($r['title']) ?></td>
          <td><?= (int)$r['credit_hours'] ?></td>
          <td><?= $r['assignment_marks'] !== null ? e($r['assignment_marks']) : '-' ?></td>
          <td><?= $r['midterm_marks'] !== null ? e($r['midterm_marks']) : '-' ?></td>
          <td><?= $r['final_marks'] !== null ? e($r['final_marks']) : '-' ?></td>
          <td><?= $r['total_marks'] !== null ? e($r['total_marks']) : '-' ?></td>
          <td><?= $r['grade'] ? '<span class="badge bg-primary">'.e($r['grade']).'</span>' : '<span class="text-muted">Pending</span>' ?></td>
          <td><?= $r['grade_point'] !== null ? e($r['grade_point']) : '-' ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$results): ?><tr><td colspan="8" class="text-center text-muted py-4">No results available yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
