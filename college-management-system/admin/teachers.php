<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$base = '..';
$page_title = 'Manage Teachers';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $name = clean($_POST['name'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $empId = clean($_POST['employee_id'] ?? '');
    $phone = clean($_POST['phone'] ?? '');
    $deptId = (int)($_POST['department_id'] ?? 0) ?: null;
    $designation = clean($_POST['designation'] ?? '');
    $qualification = clean($_POST['qualification'] ?? '');
    $address = clean($_POST['address'] ?? '');
    $username = clean($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($name === '' || $email === '' || $empId === '') {
        set_flash('error', 'Name, email and employee ID are required.');
        redirect('teachers.php' . ($id ? "?edit=$id" : ''));
    }

    try {
        $pdo->beginTransaction();
        if ($id > 0) {
            $stmt = $pdo->prepare(
                "UPDATE teachers SET name=?, email=?, employee_id=?, phone=?, department_id=?, designation=?, qualification=?, address=? WHERE id=?"
            );
            $stmt->execute([$name, $email, $empId, $phone, $deptId, $designation, $qualification, $address, $id]);
            $userId = $pdo->prepare("SELECT user_id FROM teachers WHERE id=?");
            $userId->execute([$id]);
            $uid = $userId->fetchColumn();
            $pdo->prepare("UPDATE users SET email=? WHERE id=?")->execute([$email, $uid]);
            if ($password !== '') {
                $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($password, PASSWORD_DEFAULT), $uid]);
            }
            set_flash('success', 'Teacher updated successfully.');
        } else {
            if ($username === '' || $password === '') {
                throw new Exception('Username and initial password are required.');
            }
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?,?,?,'teacher')");
            $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $userId = $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                "INSERT INTO teachers (user_id, employee_id, name, email, phone, department_id, designation, qualification, address)
                 VALUES (?,?,?,?,?,?,?,?,?)"
            );
            $stmt->execute([$userId, $empId, $name, $email, $phone, $deptId, $designation, $qualification, $address]);
            set_flash('success', 'Teacher added successfully.');
        }
        $pdo->commit();
        log_activity($pdo, current_user_id(), 'TEACHER_SAVE', "Saved teacher: $name");
    } catch (Exception $e) {
        $pdo->rollBack();
        set_flash('error', 'Could not save teacher: ' . $e->getMessage());
    }
    redirect('teachers.php');
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("SELECT user_id FROM teachers WHERE id=?");
    $stmt->execute([$id]);
    $uid = $stmt->fetchColumn();
    if ($uid) {
        $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$uid]);
        set_flash('success', 'Teacher deleted.');
    }
    redirect('teachers.php');
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM teachers WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

$departments = $pdo->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();
$teachers = $pdo->query(
    "SELECT t.*, d.name AS dept_name, u.status,
      (SELECT COUNT(*) FROM teacher_courses tc WHERE tc.teacher_id = t.id) AS course_count
     FROM teachers t
     LEFT JOIN departments d ON d.id = t.department_id
     LEFT JOIN users u ON u.id = t.user_id
     ORDER BY t.id DESC"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><?= $editRow ? 'Edit Teacher' : 'Add New Teacher' ?></div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
          <div class="mb-2"><label class="form-label">Full Name</label>
            <input type="text" name="name" class="form-control" required value="<?= e($editRow['name'] ?? '') ?>"></div>
          <div class="mb-2"><label class="form-label">Employee ID</label>
            <input type="text" name="employee_id" class="form-control" required value="<?= e($editRow['employee_id'] ?? '') ?>"></div>
          <div class="mb-2"><label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required value="<?= e($editRow['email'] ?? '') ?>"></div>
          <div class="mb-2"><label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?= e($editRow['phone'] ?? '') ?>"></div>

          <?php if (!$editRow): ?>
          <div class="mb-2"><label class="form-label">Login Username</label>
            <input type="text" name="username" class="form-control" required></div>
          <div class="mb-2"><label class="form-label">Initial Password</label>
            <input type="password" name="password" class="form-control" required minlength="8"></div>
          <?php else: ?>
          <div class="mb-2"><label class="form-label">Reset Password <span class="text-muted small">(optional)</span></label>
            <input type="password" name="password" class="form-control" minlength="8"></div>
          <?php endif; ?>

          <div class="mb-2"><label class="form-label">Department</label>
            <select name="department_id" class="form-select">
              <option value="">—</option>
              <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>" <?= (($editRow['department_id'] ?? null) == $d['id']) ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Designation</label>
            <input type="text" name="designation" class="form-control" placeholder="e.g. Assistant Professor" value="<?= e($editRow['designation'] ?? '') ?>"></div>
          <div class="mb-2"><label class="form-label">Qualification</label>
            <input type="text" name="qualification" class="form-control" value="<?= e($editRow['qualification'] ?? '') ?>"></div>
          <div class="mb-3"><label class="form-label">Address</label>
            <input type="text" name="address" class="form-control" value="<?= e($editRow['address'] ?? '') ?>"></div>

          <button class="btn btn-primary w-100"><i class="fa-solid fa-floppy-disk me-1"></i> <?= $editRow ? 'Update Teacher' : 'Add Teacher' ?></button>
          <?php if ($editRow): ?><a href="teachers.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a><?php endif; ?>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>All Teachers (<?= count($teachers) ?>)</span>
        <input type="text" class="form-control form-control-sm w-auto" placeholder="Search..." data-table-search="#teacherTable">
      </div>
      <div class="card-body table-responsive">
        <table class="table table-hover" id="teacherTable">
          <thead><tr><th>Employee ID</th><th>Name</th><th>Department</th><th>Designation</th><th>Courses</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($teachers as $t): ?>
            <tr>
              <td><?= e($t['employee_id']) ?></td>
              <td><?= e($t['name']) ?></td>
              <td><?= e($t['dept_name'] ?? '-') ?></td>
              <td><?= e($t['designation'] ?: '-') ?></td>
              <td><?= (int)$t['course_count'] ?></td>
              <td><?= $t['status'] === 'active' ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' ?></td>
              <td>
                <a href="?edit=<?= (int)$t['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                <a href="?delete=<?= (int)$t['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete this teacher and their account?"><i class="fa-solid fa-trash"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$teachers): ?><tr><td colspan="7" class="text-center text-muted py-4">No teachers found.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
