<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$base = '..';
$page_title = 'Manage Programs';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $name = clean($_POST['name'] ?? '');
    $deptId = (int)($_POST['department_id'] ?? 0);
    $duration = (int)($_POST['duration_years'] ?? 4);

    if ($name === '' || $deptId <= 0) {
        set_flash('error', 'Program name and department are required.');
    } else {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE programs SET name=?, department_id=?, duration_years=? WHERE id=?");
            $stmt->execute([$name, $deptId, $duration, $id]);
            set_flash('success', 'Program updated.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO programs (name, department_id, duration_years) VALUES (?,?,?)");
            $stmt->execute([$name, $deptId, $duration]);
            set_flash('success', 'Program added.');
        }
        log_activity($pdo, current_user_id(), 'PROGRAM_SAVE', "Saved program: $name");
    }
    redirect('programs.php');
}

if (isset($_GET['delete'])) {
    try {
        $pdo->prepare("DELETE FROM programs WHERE id=?")->execute([(int)$_GET['delete']]);
        set_flash('success', 'Program deleted.');
    } catch (PDOException $e) {
        set_flash('error', 'Cannot delete: program is in use by students/courses.');
    }
    redirect('programs.php');
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM programs WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

$departments = $pdo->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();
$programs = $pdo->query(
    "SELECT p.*, d.name AS dept_name FROM programs p
     LEFT JOIN departments d ON d.id = p.department_id ORDER BY p.name"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><?= $editRow ? 'Edit Program' : 'Add New Program' ?></div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
          <div class="mb-3">
            <label class="form-label">Program Name</label>
            <input type="text" name="name" class="form-control" required value="<?= e($editRow['name'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Department</label>
            <select name="department_id" class="form-select" required>
              <option value="">Select department</option>
              <?php foreach ($departments as $d): ?>
                <option value="<?= (int)$d['id'] ?>" <?= (($editRow['department_id'] ?? null) == $d['id']) ? 'selected' : '' ?>><?= e($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Duration (years)</label>
            <input type="number" name="duration_years" min="1" max="6" class="form-control" value="<?= e($editRow['duration_years'] ?? 4) ?>">
          </div>
          <button class="btn btn-primary w-100"><i class="fa-solid fa-floppy-disk me-1"></i> <?= $editRow ? 'Update' : 'Save' ?></button>
          <?php if ($editRow): ?><a href="programs.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a><?php endif; ?>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">All Programs (<?= count($programs) ?>)</div>
      <div class="card-body table-responsive">
        <table class="table table-hover">
          <thead><tr><th>Name</th><th>Department</th><th>Duration</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($programs as $p): ?>
            <tr>
              <td><?= e($p['name']) ?></td>
              <td><?= e($p['dept_name'] ?? '-') ?></td>
              <td><?= (int)$p['duration_years'] ?> years</td>
              <td>
                <a href="?edit=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                <a href="?delete=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete this program?"><i class="fa-solid fa-trash"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$programs): ?><tr><td colspan="4" class="text-center text-muted py-4">No programs found.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
