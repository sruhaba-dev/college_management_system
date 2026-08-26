<?php
require_once __DIR__ . '/../config/config.php';
require_role('student');
$base = '..';
$page_title = 'Announcements';

$studentId = $_SESSION['profile_id'];

$notices = $pdo->prepare(
    "SELECT n.*, c.code FROM notices n LEFT JOIN courses c ON c.id = n.course_id
     WHERE n.role_target IN ('all','student')
       AND (n.course_id IS NULL OR n.course_id IN (SELECT course_id FROM enrollments WHERE student_id = ?))
     ORDER BY n.is_important DESC, n.created_at DESC"
);
$notices->execute([$studentId]);
$notices = $notices->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="card">
  <div class="card-header">Announcements (<?= count($notices) ?>)</div>
  <div class="card-body">
    <?php foreach ($notices as $n): ?>
      <div class="notice-item <?= $n['is_important'] ? 'important' : '' ?>">
        <div class="d-flex justify-content-between align-items-start">
          <strong><?= e($n['title']) ?></strong>
          <?php if ($n['is_important']): ?><span class="badge badge-important">Important</span><?php endif; ?>
        </div>
        <div class="text-muted small mb-1">
          <?= fmt_date($n['created_at'], 'd M Y, H:i') ?>
          <?php if ($n['code']): ?> &middot; <span class="badge bg-secondary"><?= e($n['code']) ?></span><?php endif; ?>
        </div>
        <div><?= nl2br(e($n['content'])) ?></div>
      </div>
    <?php endforeach; ?>
    <?php if (!$notices): ?><p class="text-muted text-center py-4 mb-0">No announcements yet.</p><?php endif; ?>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
