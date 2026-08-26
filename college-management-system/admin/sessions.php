<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$base = '..';
$page_title = 'Academic Sessions';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $name = clean($_POST['name'] ?? '');
    $start = clean($_POST['start_date'] ?? '');
    $end = clean($_POST['end_date'] ?? '');
    $isCurrent = isset($_POST['is_current']) ? 1 : 0;

    if ($name === '' || $start === '' || $end === '') {
        set_flash('error', 'All fields are required.');
    } else {
        if ($isCurrent) {
            $pdo->exec("UPDATE academic_sessions SET is_current = 0");
        }
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE academic_sessions SET name=?, start_date=?, end_date=?, is_current=? WHERE id=?");
            $stmt->execute([$name, $start, $end, $isCurrent, $id]);
            set_flash('success', 'Session updated.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO academic_sessions (name, start_date, end_date, is_current) VALUES (?,?,?,?)");
            $stmt->execute([$name, $start, $end, $isCurrent]);
            set_flash('success', 'Session added.');
        }
    }
    redirect('sessions.php');
}

if (isset($_GET['delete'])) {
    try {
        $pdo->prepare("DELETE FROM academic_sessions WHERE id=?")->execute([(int)$_GET['delete']]);
        set_flash('success', 'Session deleted.');
    } catch (PDOException $e) {
        set_flash('error', 'Cannot delete: session is in use.');
    }
    redirect('sessions.php');
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM academic_sessions WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}
$sessions = $pdo->query("SELECT * FROM academic_sessions ORDER BY start_date DESC")->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><?= $editRow ? 'Edit Session' : 'Add Academic Session' ?></div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
          <div class="mb-3">
            <label class="form-label">Session Name</label>
            <input type="text" name="name" class="form-control" placeholder="e.g. Fall 2026" required value="<?= e($editRow['name'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Start Date</label>
            <input type="date" name="start_date" class="form-control" required value="<?= e($editRow['start_date'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">End Date</label>
            <input type="date" name="end_date" class="form-control" required value="<?= e($editRow['end_date'] ?? '') ?>">
          </div>
          <div class="form-check mb-3">
            <input type="checkbox" name="is_current" class="form-check-input" id="isCurrent" <?= !empty($editRow['is_current']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="isCurrent">Set as current session</label>
          </div>
          <button class="btn btn-primary w-100"><?= $editRow ? 'Update' : 'Save' ?></button>
          <?php if ($editRow): ?><a href="sessions.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a><?php endif; ?>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">All Sessions</div>
      <div class="card-body table-responsive">
        <table class="table table-hover">
          <thead><tr><th>Name</th><th>Start</th><th>End</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($sessions as $s): ?>
            <tr>
              <td><?= e($s['name']) ?></td>
              <td><?= fmt_date($s['start_date']) ?></td>
              <td><?= fmt_date($s['end_date']) ?></td>
              <td><?= $s['is_current'] ? '<span class="badge bg-success">Current</span>' : '<span class="badge bg-secondary">Archived</span>' ?></td>
              <td>
                <a href="?edit=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                <a href="?delete=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete this session?"><i class="fa-solid fa-trash"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$sessions): ?><tr><td colspan="5" class="text-center text-muted py-4">No sessions found.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
