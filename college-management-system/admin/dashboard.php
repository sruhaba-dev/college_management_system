<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$base = '..';
$page_title = 'Admin Dashboard';

$stats = [
    'students'    => $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn(),
    'teachers'    => $pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn(),
    'courses'     => $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn(),
    'departments' => $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn(),
];

$feeCollected = (float)$pdo->query("SELECT COALESCE(SUM(amount_paid),0) FROM fees")->fetchColumn();
$feePending   = (float)$pdo->query("SELECT COALESCE(SUM(amount_due - amount_paid),0) FROM fees")->fetchColumn();

$attendanceStats = $pdo->query(
    "SELECT status, COUNT(*) c FROM attendance GROUP BY status"
)->fetchAll(PDO::FETCH_KEY_PAIR);
$totalAttendance = array_sum($attendanceStats);
$presentPct = $totalAttendance > 0 ? round((($attendanceStats['present'] ?? 0) / $totalAttendance) * 100) : 0;

$recentActivities = $pdo->query(
    "SELECT al.*, u.username FROM activity_logs al LEFT JOIN users u ON u.id = al.user_id
     ORDER BY al.created_at DESC LIMIT 8"
)->fetchAll();

$recentNotices = $pdo->query(
    "SELECT * FROM notices ORDER BY created_at DESC LIMIT 5"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon bg-icon-blue"><i class="fa-solid fa-user-graduate"></i></div>
      <div><div class="stat-value"><?= (int)$stats['students'] ?></div><div class="stat-label">Total Students</div></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon bg-icon-orange"><i class="fa-solid fa-chalkboard-user"></i></div>
      <div><div class="stat-value"><?= (int)$stats['teachers'] ?></div><div class="stat-label">Total Teachers</div></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon bg-icon-green"><i class="fa-solid fa-book"></i></div>
      <div><div class="stat-value"><?= (int)$stats['courses'] ?></div><div class="stat-label">Total Courses</div></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon bg-icon-cyan"><i class="fa-solid fa-building-columns"></i></div>
      <div><div class="stat-value"><?= (int)$stats['departments'] ?></div><div class="stat-label">Departments</div></div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon bg-icon-green"><i class="fa-solid fa-sack-dollar"></i></div>
      <div><div class="stat-value" style="font-size:1.1rem;"><?= fmt_money($feeCollected) ?></div><div class="stat-label">Fee Collected</div></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon bg-icon-red"><i class="fa-solid fa-hourglass-half"></i></div>
      <div><div class="stat-value" style="font-size:1.1rem;"><?= fmt_money($feePending) ?></div><div class="stat-label">Pending Fees</div></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon bg-icon-yellow"><i class="fa-solid fa-clipboard-check"></i></div>
      <div><div class="stat-value"><?= $presentPct ?>%</div><div class="stat-label">Attendance Rate</div></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon bg-icon-blue"><i class="fa-solid fa-bullhorn"></i></div>
      <div><div class="stat-value"><?= count($recentNotices) ?></div><div class="stat-label">Recent Notices</div></div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header"><i class="fa-solid fa-clock-rotate-left me-2"></i>Recent Activity</div>
      <div class="card-body">
        <?php if (!$recentActivities): ?>
          <p class="text-muted mb-0">No recent activity.</p>
        <?php else: ?>
          <table class="table table-sm">
            <thead><tr><th>User</th><th>Action</th><th>Description</th><th>When</th></tr></thead>
            <tbody>
            <?php foreach ($recentActivities as $log): ?>
              <tr>
                <td><?= e($log['username'] ?? 'System') ?></td>
                <td><span class="badge bg-secondary"><?= e($log['action']) ?></span></td>
                <td><?= e($log['description']) ?></td>
                <td class="text-muted small"><?= fmt_date($log['created_at'], 'd M, H:i') ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fa-solid fa-bullhorn me-2"></i>Latest Notices</span>
        <a href="notices.php" class="small">Manage</a>
      </div>
      <div class="card-body">
        <?php if (!$recentNotices): ?>
          <p class="text-muted mb-0">No notices posted yet.</p>
        <?php else: foreach ($recentNotices as $n): ?>
          <div class="notice-item <?= $n['is_important'] ? 'important' : '' ?>">
            <div class="d-flex justify-content-between">
              <strong><?= e($n['title']) ?></strong>
              <?php if ($n['is_important']): ?><span class="badge badge-important">Important</span><?php endif; ?>
            </div>
            <div class="text-muted small mb-1"><?= fmt_date($n['created_at'], 'd M Y') ?></div>
            <div class="small"><?= e(mb_strimwidth($n['content'], 0, 100, '...')) ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require BASE_PATH . '/includes/footer.php'; ?>
