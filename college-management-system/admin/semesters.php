<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$base = '..';
$page_title = 'Manage Semesters';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $name = clean($_POST['name'] ?? '');
    $programId = (int)($_POST['program_id'] ?? 0);
    $sessionId = (int)($_POST['session_id'] ?? 0);
    $number = (int)($_POST['semester_number'] ?? 1);

    if ($name === '' || $programId <= 0 || $sessionId <= 0) {
        set_flash('error', 'All fields are required.');
    } else {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE semesters SET name=?, program_id=?, session_id=?, semester_number=? WHERE id=?");
            $stmt->execute([$name, $programId, $sessionId, $number, $id]);
            set_flash('success', 'Semester updated.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO semesters (name, program_id, session_id, semester_number) VALUES (?,?,?,?)");
            $stmt->execute([$name, $programId, $sessionId, $number]);
            set_flash('success', 'Semester added.');
        }
    }
    redirect('semesters.php');
}

if (isset($_GET['delete'])) {
    try {
        $pdo->prepare("DELETE FROM semesters WHERE id=?")->execute([(int)$_GET['delete']]);
        set_flash('success', 'Semester deleted.');
    } catch (PDOException $e) {
        set_flash('error', 'Cannot delete: semester is in use by students/courses.');
    }
    redirect('semesters.php');
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM semesters WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

$programs = $pdo->query("SELECT id, name FROM programs ORDER BY name")->fetchAll();
$sessionsList = $pdo->query("SELECT id, name FROM academic_sessions ORDER BY start_date DESC")->fetchAll();
$semesters = $pdo->query(
    "SELECT sm.*, p.name AS program_name, s.name AS session_name
     FROM semesters sm
     LEFT JOIN programs p ON p.id = sm.program_id
     LEFT JOIN academic_sessions s ON s.id = sm.session_id
     ORDER BY sm.id DESC"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><?= $editRow ? 'Edit Semester' : 'Add Semester' ?></div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
          <div class="mb-3">
            <label class="form-label">Semester Name</label>
            <input type="text" name="name" class="form-control" required value="<?= e($editRow['name'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Program</label>
            <select name="program_id" class="form-select" required>
              <option value="">Select program</option>
              <?php foreach ($programs as $p): ?>
                <option value="<?= (int)$p['id'] ?>" <?= (($editRow['program_id'] ?? null) == $p['id']) ? 'selected' : '' ?>><?= e($p['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Academic Session</label>
            <select name="session_id" class="form-select" required>
              <option value="">Select session</option>
              <?php foreach ($sessionsList as $s): ?>
                <option value="<?= (int)$s['id'] ?>" <?= (($editRow['session_id'] ?? null) == $s['id']) ? 'selected' : '' ?>><?= e($s['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Semester Number</label>
            <input type="number" name="semester_number" min="1" max="12" class="form-control" value="<?= e($editRow['semester_number'] ?? 1) ?>">
          </div>
          <button class="btn btn-primary w-100"><?= $editRow ? 'Update' : 'Save' ?></button>
          <?php if ($editRow): ?><a href="semesters.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a><?php endif; ?>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">All Semesters (<?= count($semesters) ?>)</div>
      <div class="card-body table-responsive">
        <table class="table table-hover">
          <thead><tr><th>Name</th><th>Program</th><th>Session</th><th>#</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($semesters as $s): ?>
            <tr>
              <td><?= e($s['name']) ?></td>
              <td><?= e($s['program_name'] ?? '-') ?></td>
              <td><?= e($s['session_name'] ?? '-') ?></td>
              <td><?= (int)$s['semester_number'] ?></td>
              <td>
                <a href="?edit=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                <a href="?delete=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete this semester?"><i class="fa-solid fa-trash"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$semesters): ?><tr><td colspan="5" class="text-center text-muted py-4">No semesters found.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
