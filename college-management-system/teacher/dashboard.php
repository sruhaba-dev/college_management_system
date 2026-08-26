<?php
require_once __DIR__ . '/../config/config.php';
require_role('teacher');
$base = '..';
$page_title = 'Teacher Dashboard';

$teacherId = $_SESSION['profile_id'];

$courseCount = $pdo->prepare("SELECT COUNT(*) FROM teacher_courses WHERE teacher_id = ?");
$courseCount->execute([$teacherId]);
$courseCount = $courseCount->fetchColumn();

$studentCount = $pdo->prepare(
    "SELECT COUNT(DISTINCT en.student_id) FROM enrollments en
     WHERE en.course_id IN (SELECT course_id FROM teacher_courses WHERE teacher_id = ?)"
);
$studentCount->execute([$teacherId]);
$studentCount = $studentCount->fetchColumn();

$today = date('l'); // e.g. "Monday"
$todayClasses = $pdo->prepare(
    "SELECT tt.*, c.code, c.title, cr.room_no FROM timetable tt
     JOIN courses c ON c.id = tt.course_id
     LEFT JOIN classrooms cr ON cr.id = tt.classroom_id
     WHERE tt.teacher_id = ? AND tt.day_of_week = ? ORDER BY tt.start_time"
);
$todayClasses->execute([$teacherId, $today]);
$todayClasses = $todayClasses->fetchAll();

$attStats = $pdo->prepare(
    "SELECT a.status, COUNT(*) c FROM attendance a
     WHERE a.course_id IN (SELECT course_id FROM teacher_courses WHERE teacher_id = ?)
     GROUP BY a.status"
);
$attStats->execute([$teacherId]);
$attStats = $attStats->fetchAll(PDO::FETCH_KEY_PAIR);
$totalAtt = array_sum($attStats);
$presentPct = $totalAtt > 0 ? round((($attStats['present'] ?? 0) / $totalAtt) * 100) : 0;

$recentAssignments = $pdo->prepare(
    "SELECT a.*, c.code FROM assignments a JOIN courses c ON c.id = a.course_id
     WHERE a.teacher_id = ? ORDER BY a.created_at DESC LIMIT 5"
);
$recentAssignments->execute([$teacherId]);
$recentAssignments = $recentAssignments->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-icon-blue"><i class="fa-solid fa-book"></i></div>
      <div><div class="stat-value"><?= (int)$courseCount ?></div><div class="stat-label">Assigned Courses</div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-icon-green"><i class="fa-solid fa-user-graduate"></i></div>
      <div><div class="stat-value"><?= (int)$studentCount ?></div><div class="stat-label">Total Students</div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-icon-yellow"><i class="fa-solid fa-chalkboard"></i></div>
      <div><div class="stat-value"><?= count($todayClasses) ?></div><div class="stat-label">Today's Classes</div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-icon-cyan"><i class="fa-solid fa-clipboard-check"></i></div>
      <div><div class="stat-value"><?= $presentPct ?>%</div><div class="stat-label">Attendance Rate</div></div></div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header"><i class="fa-solid fa-calendar-day me-2"></i>Today's Classes (<?= e($today) ?>)</div>
      <div class="card-body">
        <?php if (!$todayClasses): ?>
          <p class="text-muted mb-0">No classes scheduled for today.</p>
        <?php else: foreach ($todayClasses as $c): ?>
          <div class="notice-item">
            <strong><?= e($c['code']) ?> - <?= e($c['title']) ?></strong>
            <div class="text-muted small"><?= date('h:i A', strtotime($c['start_time'])) ?> - <?= date('h:i A', strtotime($c['end_time'])) ?> &middot; Room <?= e($c['room_no'] ?? '-') ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fa-solid fa-file-lines me-2"></i>Recent Assignments</span>
        <a href="assignments.php" class="small">Manage</a>
      </div>
      <div class="card-body">
        <?php if (!$recentAssignments): ?>
          <p class="text-muted mb-0">No assignments posted yet.</p>
        <?php else: foreach ($recentAssignments as $a): ?>
          <div class="notice-item">
            <strong><?= e($a['title']) ?></strong> <span class="badge bg-secondary"><?= e($a['code']) ?></span>
            <div class="text-muted small">Due: <?= fmt_date($a['due_date']) ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
