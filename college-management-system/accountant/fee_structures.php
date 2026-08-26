<?php
require_once __DIR__ . '/../config/config.php';
require_role('accountant');
$base = '..';
$page_title = 'Fee Structures';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    verify_csrf();
    $title = clean($_POST['title'] ?? '');
    $programId = (int)($_POST['program_id'] ?? 0) ?: null;
    $semesterId = (int)($_POST['semester_id'] ?? 0) ?: null;
    $tuition = (float)($_POST['tuition_fee'] ?? 0);
    $exam = (float)($_POST['exam_fee'] ?? 0);
    $library = (float)($_POST['library_fee'] ?? 0);
    $other = (float)($_POST['other_charges'] ?? 0);

    if ($title === '') {
        set_flash('error', 'Title is required.');
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO fee_structures (program_id, semester_id, title, tuition_fee, exam_fee, library_fee, other_charges)
             VALUES (?,?,?,?,?,?,?)"
        );
        $stmt->execute([$programId, $semesterId, $title, $tuition, $exam, $library, $other]);
        set_flash('success', 'Fee structure created.');
    }
    redirect('fee_structures.php');
}

if (isset($_GET['delete'])) {
    try {
        $pdo->prepare("DELETE FROM fee_structures WHERE id=?")->execute([(int)$_GET['delete']]);
        set_flash('success', 'Fee structure deleted.');
    } catch (PDOException $e) {
        set_flash('error', 'Cannot delete: structure is used in existing challans.');
    }
    redirect('fee_structures.php');
}

$programs = $pdo->query("SELECT id, name FROM programs ORDER BY name")->fetchAll();
$semesters = $pdo->query("SELECT id, name FROM semesters ORDER BY name")->fetchAll();
$structures = $pdo->query(
    "SELECT fs.*, p.name AS program_name, s.name AS sem_name
     FROM fee_structures fs
     LEFT JOIN programs p ON p.id = fs.program_id
     LEFT JOIN semesters s ON s.id = fs.semester_id
     ORDER BY fs.created_at DESC"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">New Fee Structure</div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save">
          <div class="mb-2"><label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" required placeholder="e.g. CS Semester 1 Fee"></div>
          <div class="mb-2"><label class="form-label">Program</label>
            <select name="program_id" class="form-select">
              <option value="">—</option>
              <?php foreach ($programs as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Semester</label>
            <select name="semester_id" class="form-select">
              <option value="">—</option>
              <?php foreach ($semesters as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Tuition Fee</label><input type="number" step="0.01" name="tuition_fee" class="form-control" value="0"></div>
          <div class="mb-2"><label class="form-label">Exam Fee</label><input type="number" step="0.01" name="exam_fee" class="form-control" value="0"></div>
          <div class="mb-2"><label class="form-label">Library Fee</label><input type="number" step="0.01" name="library_fee" class="form-control" value="0"></div>
          <div class="mb-3"><label class="form-label">Other Charges</label><input type="number" step="0.01" name="other_charges" class="form-control" value="0"></div>
          <button class="btn btn-primary w-100"><i class="fa-solid fa-plus me-1"></i> Create Structure</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">All Fee Structures (<?= count($structures) ?>)</div>
      <div class="card-body table-responsive">
        <table class="table table-hover">
          <thead><tr><th>Title</th><th>Program</th><th>Semester</th><th>Tuition</th><th>Total</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($structures as $s): ?>
            <tr>
              <td><?= e($s['title']) ?></td>
              <td><?= e($s['program_name'] ?? '-') ?></td>
              <td><?= e($s['sem_name'] ?? '-') ?></td>
              <td><?= fmt_money($s['tuition_fee']) ?></td>
              <td><strong><?= fmt_money($s['total']) ?></strong></td>
              <td><a href="?delete=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete this fee structure?"><i class="fa-solid fa-trash"></i></a></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$structures): ?><tr><td colspan="6" class="text-center text-muted py-4">No fee structures created yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
