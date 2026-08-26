<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$base = '..';
$page_title = 'Manage Departments';

// -------- Handle Create / Update --------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save') {
    verify_csrf();
    $id   = (int)($_POST['id'] ?? 0);
    $name = clean($_POST['name'] ?? '');
    $code = strtoupper(clean($_POST['code'] ?? ''));

    if ($name === '' || $code === '') {
        set_flash('error', 'Name and code are required.');
    } else {
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE departments SET name = ?, code = ? WHERE id = ?");
                $stmt->execute([$name, $code, $id]);
                set_flash('success', 'Department updated successfully.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO departments (name, code) VALUES (?, ?)");
                $stmt->execute([$name, $code]);
                set_flash('success', 'Department added successfully.');
            }
            log_activity($pdo, current_user_id(), 'DEPARTMENT_SAVE', "Saved department: $name");
        } catch (PDOException $e) {
            set_flash('error', 'Department code must be unique. ' . $e->getMessage());
        }
    }
    redirect('departments.php');
}

// -------- Handle Delete --------
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
        $stmt->execute([$id]);
        set_flash('success', 'Department deleted.');
        log_activity($pdo, current_user_id(), 'DEPARTMENT_DELETE', "Deleted department id $id");
    } catch (PDOException $e) {
        set_flash('error', 'Cannot delete: department is referenced by other records (programs/courses).');
    }
    redirect('departments.php');
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM departments WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

$departments = $pdo->query(
    "SELECT d.*, (SELECT COUNT(*) FROM programs p WHERE p.department_id = d.id) AS program_count,
            (SELECT COUNT(*) FROM courses c WHERE c.department_id = d.id) AS course_count
     FROM departments d ORDER BY d.name"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><?= $editRow ? 'Edit Department' : 'Add New Department' ?></div>
      <div class="card-body">
        <form method="post" class="needs-validation" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
          <div class="mb-3">
            <label class="form-label">Department Name</label>
            <input type="text" name="name" class="form-control" required value="<?= e($editRow['name'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Department Code</label>
            <input type="text" name="code" class="form-control" required maxlength="20" value="<?= e($editRow['code'] ?? '') ?>">
          </div>
          <button class="btn btn-primary w-100" type="submit">
            <i class="fa-solid fa-floppy-disk me-1"></i> <?= $editRow ? 'Update' : 'Save' ?>
          </button>
          <?php if ($editRow): ?>
            <a href="departments.php" class="btn btn-outline-secondary w-100 mt-2">Cancel Edit</a>
          <?php endif; ?>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>All Departments (<?= count($departments) ?>)</span>
        <input type="text" class="form-control form-control-sm w-auto" placeholder="Search..." data-table-search="#deptTable">
      </div>
      <div class="card-body table-responsive">
        <table class="table table-hover" id="deptTable">
          <thead><tr><th>Name</th><th>Code</th><th>Programs</th><th>Courses</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($departments as $d): ?>
            <tr>
              <td><?= e($d['name']) ?></td>
              <td><span class="badge bg-secondary"><?= e($d['code']) ?></span></td>
              <td><?= (int)$d['program_count'] ?></td>
              <td><?= (int)$d['course_count'] ?></td>
              <td>
                <a href="?edit=<?= (int)$d['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                <a href="?delete=<?= (int)$d['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete this department?"><i class="fa-solid fa-trash"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$departments): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">No departments found.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require BASE_PATH . '/includes/footer.php'; ?>
