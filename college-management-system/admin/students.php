<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$base = '..';
$page_title = 'Manage Students';

// -------- Save (Create / Update) --------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    verify_csrf();
    $id       = (int)($_POST['id'] ?? 0);
    $name     = clean($_POST['name'] ?? '');
    $email    = clean($_POST['email'] ?? '');
    $rollNo   = clean($_POST['roll_no'] ?? '');
    $phone    = clean($_POST['phone'] ?? '');
    $deptId   = (int)($_POST['department_id'] ?? 0) ?: null;
    $progId   = (int)($_POST['program_id'] ?? 0) ?: null;
    $semId    = (int)($_POST['semester_id'] ?? 0) ?: null;
    $sessId   = (int)($_POST['session_id'] ?? 0) ?: null;
    $address  = clean($_POST['address'] ?? '');
    $dob      = clean($_POST['dob'] ?? '') ?: null;
    $gender   = clean($_POST['gender'] ?? '') ?: null;
    $guardian = clean($_POST['guardian_name'] ?? '');
    $gPhone   = clean($_POST['guardian_phone'] ?? '');
    $username = clean($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($name === '' || $email === '' || $rollNo === '') {
        set_flash('error', 'Name, email and roll number are required.');
        redirect('students.php' . ($id ? "?edit=$id" : ''));
    }

    try {
        $pdo->beginTransaction();

        if ($id > 0) {
            // Update existing student profile
            $stmt = $pdo->prepare(
                "UPDATE students SET name=?, email=?, roll_no=?, phone=?, department_id=?, program_id=?,
                 semester_id=?, session_id=?, address=?, dob=?, gender=?, guardian_name=?, guardian_phone=? WHERE id=?"
            );
            $stmt->execute([$name, $email, $rollNo, $phone, $deptId, $progId, $semId, $sessId, $address, $dob, $gender, $guardian, $gPhone, $id]);

            $stuStmt = $pdo->prepare("SELECT user_id FROM students WHERE id=?");
            $stuStmt->execute([$id]);
            $userId = $stuStmt->fetchColumn();
            $pdo->prepare("UPDATE users SET email=? WHERE id=?")->execute([$email, $userId]);
            if ($password !== '') {
                $pdo->prepare("UPDATE users SET password=? WHERE id=?")
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
            }
            set_flash('success', 'Student updated successfully.');
        } else {
            if ($username === '' || $password === '') {
                throw new Exception('Username and initial password are required for a new student.');
            }
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?,?,?,'student')");
            $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $userId = $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                "INSERT INTO students (user_id, roll_no, name, email, phone, department_id, program_id, semester_id,
                 session_id, address, dob, gender, guardian_name, guardian_phone)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
            );
            $stmt->execute([$userId, $rollNo, $name, $email, $phone, $deptId, $progId, $semId, $sessId, $address, $dob, $gender, $guardian, $gPhone]);
            set_flash('success', 'Student added successfully.');
        }

        $pdo->commit();
        log_activity($pdo, current_user_id(), 'STUDENT_SAVE', "Saved student: $name");
    } catch (Exception $e) {
        $pdo->rollBack();
        set_flash('error', 'Could not save student: ' . $e->getMessage());
    }
    redirect('students.php');
}

// -------- Delete --------
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("SELECT user_id FROM students WHERE id=?");
    $stmt->execute([$id]);
    $userId = $stmt->fetchColumn();
    if ($userId) {
        $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$userId]); // cascades to students
        set_flash('success', 'Student deleted.');
        log_activity($pdo, current_user_id(), 'STUDENT_DELETE', "Deleted student id $id");
    }
    redirect('students.php');
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

$departments = $pdo->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();
$programs = $pdo->query("SELECT id, name FROM programs ORDER BY name")->fetchAll();
$semesters = $pdo->query("SELECT id, name FROM semesters ORDER BY name")->fetchAll();
$sessionsList = $pdo->query("SELECT id, name FROM academic_sessions ORDER BY start_date DESC")->fetchAll();

$students = $pdo->query(
    "SELECT s.*, d.name AS dept_name, p.name AS program_name, u.status
     FROM students s
     LEFT JOIN departments d ON d.id = s.department_id
     LEFT JOIN programs p ON p.id = s.program_id
     LEFT JOIN users u ON u.id = s.user_id
     ORDER BY s.id DESC"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><?= $editRow ? 'Edit Student' : 'Add New Student' ?></div>
      <div class="card-body">
        <form method="post" class="needs-validation" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">

          <div class="mb-2"><label class="form-label">Full Name</label>
            <input type="text" name="name" class="form-control" required value="<?= e($editRow['name'] ?? '') ?>"></div>
          <div class="mb-2"><label class="form-label">Roll No</label>
            <input type="text" name="roll_no" class="form-control" required value="<?= e($editRow['roll_no'] ?? '') ?>"></div>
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
          <div class="mb-2"><label class="form-label">Reset Password <span class="text-muted small">(leave blank to keep current)</span></label>
            <input type="password" name="password" class="form-control" minlength="8"></div>
          <?php endif; ?>

          <div class="mb-2"><label class="form-label">Department</label>
            <select name="department_id" class="form-select">
              <option value="">—</option>
              <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>" <?= (($editRow['department_id'] ?? null) == $d['id']) ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Program</label>
            <select name="program_id" class="form-select">
              <option value="">—</option>
              <?php foreach ($programs as $p): ?><option value="<?= (int)$p['id'] ?>" <?= (($editRow['program_id'] ?? null) == $p['id']) ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Semester</label>
            <select name="semester_id" class="form-select">
              <option value="">—</option>
              <?php foreach ($semesters as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (($editRow['semester_id'] ?? null) == $s['id']) ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Session</label>
            <select name="session_id" class="form-select">
              <option value="">—</option>
              <?php foreach ($sessionsList as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (($editRow['session_id'] ?? null) == $s['id']) ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
            </select></div>

          <div class="mb-2"><label class="form-label">Date of Birth</label>
            <input type="date" name="dob" class="form-control" value="<?= e($editRow['dob'] ?? '') ?>"></div>
          <div class="mb-2"><label class="form-label">Gender</label>
            <select name="gender" class="form-select">
              <option value="">—</option>
              <?php foreach (['Male','Female','Other'] as $g): ?>
                <option value="<?= $g ?>" <?= (($editRow['gender'] ?? '') === $g) ? 'selected' : '' ?>><?= $g ?></option>
              <?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Address</label>
            <input type="text" name="address" class="form-control" value="<?= e($editRow['address'] ?? '') ?>"></div>
          <div class="mb-2"><label class="form-label">Guardian Name</label>
            <input type="text" name="guardian_name" class="form-control" value="<?= e($editRow['guardian_name'] ?? '') ?>"></div>
          <div class="mb-3"><label class="form-label">Guardian Phone</label>
            <input type="text" name="guardian_phone" class="form-control" value="<?= e($editRow['guardian_phone'] ?? '') ?>"></div>

          <button class="btn btn-primary w-100"><i class="fa-solid fa-floppy-disk me-1"></i> <?= $editRow ? 'Update Student' : 'Add Student' ?></button>
          <?php if ($editRow): ?><a href="students.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a><?php endif; ?>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>All Students (<?= count($students) ?>)</span>
        <input type="text" class="form-control form-control-sm w-auto" placeholder="Search..." data-table-search="#studentTable">
      </div>
      <div class="card-body table-responsive">
        <table class="table table-hover" id="studentTable">
          <thead><tr><th>Roll No</th><th>Name</th><th>Email</th><th>Department</th><th>Program</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($students as $s): ?>
            <tr>
              <td><?= e($s['roll_no']) ?></td>
              <td><?= e($s['name']) ?></td>
              <td><?= e($s['email']) ?></td>
              <td><?= e($s['dept_name'] ?? '-') ?></td>
              <td><?= e($s['program_name'] ?? '-') ?></td>
              <td><?= $s['status'] === 'active' ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' ?></td>
              <td>
                <a href="?edit=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                <a href="?delete=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete this student and their account? This cannot be undone."><i class="fa-solid fa-trash"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$students): ?><tr><td colspan="7" class="text-center text-muted py-4">No students found.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
