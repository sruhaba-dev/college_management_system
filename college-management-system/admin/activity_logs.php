<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$base = '..';
$page_title = 'Activity Logs';

$logs = $pdo->query(
    "SELECT al.*, u.username, u.role FROM activity_logs al
     LEFT JOIN users u ON u.id = al.user_id
     ORDER BY al.created_at DESC LIMIT 300"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>System Activity Log (latest 300)</span>
    <input type="text" class="form-control form-control-sm w-auto" placeholder="Search..." data-table-search="#logsTable">
  </div>
  <div class="card-body table-responsive">
    <table class="table table-hover table-sm" id="logsTable">
      <thead><tr><th>User</th><th>Role</th><th>Action</th><th>Description</th><th>IP</th><th>When</th></tr></thead>
      <tbody>
      <?php foreach ($logs as $log): ?>
        <tr>
          <td><?= e($log['username'] ?? 'System') ?></td>
          <td class="text-capitalize"><?= e($log['role'] ?? '-') ?></td>
          <td><span class="badge bg-secondary"><?= e($log['action']) ?></span></td>
          <td><?= e($log['description']) ?></td>
          <td class="text-muted small"><?= e($log['ip_address']) ?></td>
          <td class="text-muted small"><?= fmt_date($log['created_at'], 'd M Y, H:i:s') ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$logs): ?><tr><td colspan="6" class="text-center text-muted py-4">No activity recorded yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
