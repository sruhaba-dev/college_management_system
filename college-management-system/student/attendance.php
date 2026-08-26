<?php
require_once __DIR__ . '/../config/config.php';
require_role('student');
$base = '..';
$page_title = 'My Attendance';

$studentId = $_SESSION['profile_id'];

$summary = $pdo->prepare(
    "SELECT c.id, c.code, c.title,
      SUM(a.status='present') AS present_count,
      SUM(a.status='late') AS late_count,
      SUM(a.status='absent') AS absent_count,
      COUNT(a.id) AS total
     FROM enrollments en
     JOIN courses c ON c.id = en.course_id
     LEFT JOIN attendance a ON a.student_id = en.student_id AND a.course_id = c.id
     WHERE en.student_id = ? GROUP BY c.id ORDER BY c.code"
);
$summary->execute([$studentId]);
$summary = $summary->fetchAll();

$detail = $pdo->prepare(
    "SELECT a.*, c.code FROM attendance a JOIN courses c ON c.id = a.course_id
     WHERE a.student_id = ? ORDER BY a.attendance_date DESC LIMIT 60"
);
$detail->execute([$studentId]);
$detail = $detail->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3 mb-3">
  <?php foreach ($summary as $s):
    $pct = $s['total'] > 0 ? round(($s['present_count'] / $s['total']) * 100) : 0; ?>
    <div class="col-md-6 col-lg-4">
      <div class="card h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge bg-primary"><?= e($s['code']) ?></span>
            <span class="badge <?= $pct < 75 ? 'bg-danger' : 'bg-success' ?>"><?= $pct ?>%</span>
          </div>
          <div class="fw-semibold small mb-2"><?= e($s['title']) ?></div>
          <div class="progress" style="height:8px;">
            <div class="progress-bar <?= $pct < 75 ? 'bg-danger' : 'bg-success' ?>" style="width:<?= $pct ?>%"></div>
          </div>
          <div class="text-muted small mt-2">Present <?= (int)$s['present_count'] ?> &middot; Late <?= (int)$s['late_count'] ?> &middot; Absent <?= (int)$s['absent_count'] ?></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (!$summary): ?><div class="col-12"><div class="card"><div class="card-body text-center text-muted py-4">No attendance records yet.</div></div></div><?php endif; ?>
</div>

<div class="card">
  <div class="card-header">Recent Attendance Log</div>
  <div class="card-body table-responsive">
    <table class="table table-sm">
      <thead><tr><th>Date</th><th>Course</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($detail as $d):
        $badge = ['present'=>'success','late'=>'warning','absent'=>'danger'][$d['status']]; ?>
        <tr>
          <td><?= fmt_date($d['attendance_date']) ?></td>
          <td><?= e($d['code']) ?></td>
          <td><span class="badge bg-<?= $badge ?> text-capitalize"><?= e($d['status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$detail): ?><tr><td colspan="3" class="text-center text-muted py-4">No records found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
