<?php
require_once __DIR__ . '/../config/config.php';
require_role('accountant');
$base = '..';
$page_title = 'Search Students';

$query = clean($_GET['q'] ?? '');
$students = [];

if ($query !== '') {
    $stmt = $pdo->prepare(
        "SELECT s.*, d.name AS dept_name FROM students s LEFT JOIN departments d ON d.id = s.department_id
         WHERE s.name LIKE ? OR s.roll_no LIKE ? OR s.email LIKE ? ORDER BY s.name"
    );
    $like = "%$query%";
    $stmt->execute([$like, $like, $like]);
    $students = $stmt->fetchAll();
}

$viewId = (int)($_GET['view'] ?? 0);
$viewFees = [];
$viewStudent = null;
if ($viewId) {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->execute([$viewId]);
    $viewStudent = $stmt->fetch();

    $fs = $pdo->prepare("SELECT * FROM fees WHERE student_id = ? ORDER BY created_at DESC");
    $fs->execute([$viewId]);
    $viewFees = $fs->fetchAll();
}

require BASE_PATH . '/includes/header.php';
?>
<div class="card mb-3">
  <div class="card-body">
    <form method="get" class="row g-2">
      <div class="col-md-10">
        <input type="text" name="q" class="form-control" placeholder="Search by name, roll number or email..." value="<?= e($query) ?>">
      </div>
      <div class="col-md-2"><button class="btn btn-primary w-100"><i class="fa-solid fa-magnifying-glass me-1"></i>Search</button></div>
    </form>
  </div>
</div>

<?php if ($query !== ''): ?>
<div class="card mb-3">
  <div class="card-header">Search Results (<?= count($students) ?>)</div>
  <div class="card-body table-responsive">
    <table class="table table-hover">
      <thead><tr><th>Roll No</th><th>Name</th><th>Department</th><th>Email</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($students as $s): ?>
        <tr>
          <td><?= e($s['roll_no']) ?></td>
          <td><?= e($s['name']) ?></td>
          <td><?= e($s['dept_name'] ?? '-') ?></td>
          <td><?= e($s['email']) ?></td>
          <td><a href="?q=<?= urlencode($query) ?>&view=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-primary">View Fee History</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$students): ?><tr><td colspan="5" class="text-center text-muted py-4">No students found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if ($viewStudent): ?>
<div class="card">
  <div class="card-header">Fee History for <?= e($viewStudent['name']) ?> (<?= e($viewStudent['roll_no']) ?>)</div>
  <div class="card-body table-responsive">
    <table class="table table-hover">
      <thead><tr><th>Challan#</th><th>Due</th><th>Paid</th><th>Balance</th><th>Status</th><th>Due Date</th></tr></thead>
      <tbody>
      <?php foreach ($viewFees as $f):
        $badges = ['paid'=>'success','partial'=>'warning','unpaid'=>'danger']; ?>
        <tr>
          <td><?= e($f['challan_no']) ?></td>
          <td><?= fmt_money($f['amount_due']) ?></td>
          <td><?= fmt_money($f['amount_paid']) ?></td>
          <td><?= fmt_money($f['amount_due'] - $f['amount_paid']) ?></td>
          <td><span class="badge bg-<?= $badges[$f['status']] ?>"><?= ucfirst($f['status']) ?></span></td>
          <td><?= fmt_date($f['due_date']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$viewFees): ?><tr><td colspan="6" class="text-center text-muted py-4">No fee records for this student.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php require BASE_PATH . '/includes/footer.php'; ?>
