<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$base = '..';
$page_title = 'User Accounts';

// Toggle active/inactive status
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    if ($id !== current_user_id()) {
        $pdo->prepare("UPDATE users SET status = IF(status='active','inactive','active') WHERE id=?")->execute([$id]);
        set_flash('success', 'User status updated.');
    } else {
        set_flash('error', 'You cannot deactivate your own account.');
    }
    redirect('users.php');
}

$roleFilter = clean($_GET['role'] ?? '');
$sql = "SELECT * FROM users";
$params = [];
if ($roleFilter !== '') {
    $sql .= " WHERE role = ?";
    $params[] = $roleFilter;
}
$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span>All User Accounts (<?= count($users) ?>)</span>
    <div class="d-flex gap-2">
      <select class="form-select form-select-sm" onchange="location.href='?role='+this.value">
        <option value="">All roles</option>
        <?php foreach (['admin','teacher','student','accountant','librarian'] as $r): ?>
          <option value="<?= $r ?>" <?= $roleFilter === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="text" class="form-control form-control-sm" placeholder="Search..." data-table-search="#usersTable">
    </div>
  </div>
  <div class="card-body table-responsive">
    <table class="table table-hover" id="usersTable">
      <thead><tr><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= e($u['username']) ?></td>
          <td><?= e($u['email']) ?></td>
          <td><span class="badge bg-primary text-capitalize"><?= e($u['role']) ?></span></td>
          <td><?= $u['status'] === 'active' ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' ?></td>
          <td class="small text-muted"><?= fmt_date($u['created_at']) ?></td>
          <td>
            <a href="?toggle=<?= (int)$u['id'] ?>" class="btn btn-sm btn-outline-warning" data-confirm="Toggle status for this user?">
              <i class="fa-solid fa-power-off"></i>
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$users): ?><tr><td colspan="6" class="text-center text-muted py-4">No users found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<p class="text-muted small mt-2">Tip: to create a new user, add them from the Students, Teachers, or a similar management page — that also creates their profile record.</p>
<?php require BASE_PATH . '/includes/footer.php'; ?>
