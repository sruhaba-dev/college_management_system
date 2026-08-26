<?php
require_once __DIR__ . '/../config/config.php';
require_role('student');
$base = '..';
$page_title = 'Student Dashboard';

$studentId = $_SESSION['profile_id'];

$courseCount = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE student_id = ?");
$courseCount->execute([$studentId]);
$courseCount = $courseCount->fetchColumn();

$attStats = $pdo->prepare("SELECT status, COUNT(*) c FROM attendance WHERE student_id = ? GROUP BY status");
$attStats->execute([$studentId]);
$attStats = $attStats->fetchAll(PDO::FETCH_KEY_PAIR);
$totalAtt = array_sum($attStats);
$presentPct = $totalAtt > 0 ? round((($attStats['present'] ?? 0) / $totalAtt) * 100) : 0;

$marksStmt = $pdo->prepare("SELECT AVG(grade_point) FROM marks WHERE student_id = ? AND grade_point IS NOT NULL");
$marksStmt->execute([$studentId]);
$gpa = $marksStmt->fetchColumn();
$gpa = $gpa ? round((float)$gpa, 2) : 0.0;

$pendingFees = $pdo->prepare("SELECT COALESCE(SUM(amount_due - amount_paid),0) FROM fees WHERE student_id = ?");
$pendingFees->execute([$studentId]);
$pendingFees = (float)$pendingFees->fetchColumn();

$upcomingAssignments = $pdo->prepare(
    "SELECT a.*, c.code FROM assignments a JOIN courses c ON c.id = a.course_id
     WHERE a.course_id IN (SELECT course_id FROM enrollments WHERE student_id = ?)
     AND (a.due_date IS NULL OR a.due_date >= CURDATE())
     ORDER BY a.due_date ASC LIMIT 5"
);
$upcomingAssignments->execute([$studentId]);
$upcomingAssignments = $upcomingAssignments->fetchAll();

$recentNotices = $pdo->prepare(
    "SELECT n.*, c.code FROM notices n LEFT JOIN courses c ON c.id = n.course_id
     WHERE n.role_target IN ('all','student')
       AND (n.course_id IS NULL OR n.course_id IN (SELECT course_id FROM enrollments WHERE student_id = ?))
     ORDER BY n.created_at DESC LIMIT 5"
);
$recentNotices->execute([$studentId]);
$recentNotices = $recentNotices->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-icon-blue"><i class="fa-solid fa-book"></i></div>
      <div><div class="stat-value"><?= (int)$courseCount ?></div><div class="stat-label">Enrolled Courses</div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-icon-green"><i class="fa-solid fa-clipboard-check"></i></div>
      <div><div class="stat-value"><?= $presentPct ?>%</div><div class="stat-label">Attendance</div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-icon-yellow"><i class="fa-solid fa-award"></i></div>
      <div><div class="stat-value"><?= number_format($gpa, 2) ?></div><div class="stat-label">Current GPA</div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-icon-red"><i class="fa-solid fa-money-bill"></i></div>
      <div><div class="stat-value" style="font-size:1.1rem;"><?= fmt_money($pendingFees) ?></div><div class="stat-label">Pending Fees</div></div></div>
  </div>
</div>

<?php if ($presentPct > 0 && $presentPct < 75): ?>
  <div class="alert alert-warning"><i class="fa-solid fa-triangle-exclamation me-2"></i>
    Your attendance is below 75%. Please make sure to attend upcoming classes to avoid academic penalties.
  </div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header"><i class="fa-solid fa-file-lines me-2"></i>Upcoming Assignments</div>
      <div class="card-body">
        <?php if (!$upcomingAssignments): ?>
          <p class="text-muted mb-0">No upcoming assignments.</p>
        <?php else: foreach ($upcomingAssignments as $a): ?>
          <div class="notice-item">
            <strong><?= e($a['title']) ?></strong> <span class="badge bg-secondary"><?= e($a['code']) ?></span>
            <div class="text-muted small">Due: <?= fmt_date($a['due_date']) ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header"><i class="fa-solid fa-bullhorn me-2"></i>Recent Announcements</div>
      <div class="card-body">
        <?php if (!$recentNotices): ?>
          <p class="text-muted mb-0">No announcements yet.</p>
        <?php else: foreach ($recentNotices as $n): ?>
          <div class="notice-item <?= $n['is_important'] ? 'important' : '' ?>">
            <strong><?= e($n['title']) ?></strong>
            <div class="text-muted small"><?= fmt_date($n['created_at'], 'd M Y') ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
