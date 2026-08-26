<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$base = '..';
$page_title = 'Manage Courses';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $code = strtoupper(clean($_POST['code'] ?? ''));
    $title = clean($_POST['title'] ?? '');
    $credits = (int)($_POST['credit_hours'] ?? 3);
    $deptId = (int)($_POST['department_id'] ?? 0);
    $semId = (int)($_POST['semester_id'] ?? 0) ?: null;

    if ($code === '' || $title === '' || $deptId <= 0) {
        set_flash('error', 'Course code, title and department are required.');
    } else {
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE courses SET code=?, title=?, credit_hours=?, department_id=?, semester_id=? WHERE id=?");
                $stmt->execute([$code, $title, $credits, $deptId, $semId, $id]);
                set_flash('success', 'Course updated.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO courses (code, title, credit_hours, department_id, semester_id) VALUES (?,?,?,?,?)");
                $stmt->execute([$code, $title, $credits, $deptId, $semId]);
                set_flash('success', 'Course added.');
            }
        } catch (PDOException $e) {
            set_flash('error', 'Course code must be unique.');
        }
    }
    redirect('courses.php');
}

if (isset($_GET['delete'])) {
    try {
        $pdo->prepare("DELETE FROM courses WHERE id=?")->execute([(int)$_GET['delete']]);
        set_flash('success', 'Course deleted.');
    } catch (PDOException $e) {
        set_flash('error', 'Cannot delete: course has related enrollments/marks/attendance.');
    }
    redirect('courses.php');
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

$departments = $pdo->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();
$semesters = $pdo->query("SELECT id, name FROM semesters ORDER BY name")->fetchAll();
$courses = $pdo->query(
    "SELECT c.*, d.name AS dept_name, s.name AS sem_name
     FROM courses c
     LEFT JOIN departments d ON d.id = c.department_id
     LEFT JOIN semesters s ON s.id = c.semester_id
     ORDER BY c.code"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><?= $editRow ? 'Edit Course' : 'Add New Course' ?></div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
          <div class="mb-3">
            <label class="form-label">Course Code</label>
            <input type="text" name="code" class="form-control" required value="<?= e($editRow['code'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Course Title</label>
            <input type="text" name="title" class="form-control" required value="<?= e($editRow['title'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Credit Hours</label>
            <input type="number" name="credit_hours" min="1" max="6" class="form-control" value="<?= e($editRow['credit_hours'] ?? 3) ?>">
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
            <label class="form-label">Semester (optional)</label>
            <select name="semester_id" class="form-select">
              <option value="">— None —</option>
              <?php foreach ($semesters as $s): ?>
                <option value="<?= (int)$s['id'] ?>" <?= (($editRow['semester_id'] ?? null) == $s['id']) ? 'selected' : '' ?>><?= e($s['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button class="btn btn-primary w-100"><?= $editRow ? 'Update' : 'Save' ?></button>
          <?php if ($editRow): ?><a href="courses.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a><?php endif; ?>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>All Courses (<?= count($courses) ?>)</span>
        <input type="text" class="form-control form-control-sm w-auto" placeholder="Search..." data-table-search="#courseTable">
      </div>
      <div class="card-body table-responsive">
        <table class="table table-hover" id="courseTable">
          <thead><tr><th>Code</th><th>Title</th><th>Credits</th><th>Department</th><th>Semester</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($courses as $c): ?>
            <tr>
              <td><span class="badge bg-primary"><?= e($c['code']) ?></span></td>
              <td><?= e($c['title']) ?></td>
              <td><?= (int)$c['credit_hours'] ?></td>
              <td><?= e($c['dept_name'] ?? '-') ?></td>
              <td><?= e($c['sem_name'] ?? '-') ?></td>
              <td>
                <a href="?edit=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                <a href="?delete=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete this course?"><i class="fa-solid fa-trash"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$courses): ?><tr><td colspan="6" class="text-center text-muted py-4">No courses found.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
