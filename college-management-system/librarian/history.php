<?php
require_once __DIR__ . '/../config/config.php';
require_role('librarian');
$base = '..';
$page_title = 'Borrowing History';

$query = clean($_GET['q'] ?? '');
$sql = "SELECT bi.*, b.title, s.name AS student_name, s.roll_no
        FROM book_issues bi JOIN books b ON b.id = bi.book_id JOIN students s ON s.id = bi.student_id";
$params = [];
if ($query !== '') {
    $sql .= " WHERE s.name LIKE ? OR s.roll_no LIKE ? OR b.title LIKE ?";
    $like = "%$query%";
    $params = [$like, $like, $like];
}
$sql .= " ORDER BY bi.issue_date DESC LIMIT 200";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$history = $stmt->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="card mb-3">
  <div class="card-body">
    <form method="get" class="row g-2">
      <div class="col-md-10"><input type="text" name="q" class="form-control" placeholder="Search by student, roll no, or book title..." value="<?= e($query) ?>"></div>
      <div class="col-md-2"><button class="btn btn-primary w-100">Search</button></div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">Borrowing History (<?= count($history) ?> records)</div>
  <div class="card-body table-responsive">
    <table class="table table-hover">
      <thead><tr><th>Book</th><th>Student</th><th>Issue Date</th><th>Due Date</th><th>Return Date</th><th>Status</th><th>Fine</th></tr></thead>
      <tbody>
      <?php foreach ($history as $h): ?>
        <tr>
          <td><?= e($h['title']) ?></td>
          <td><?= e($h['student_name']) ?> (<?= e($h['roll_no']) ?>)</td>
          <td><?= fmt_date($h['issue_date']) ?></td>
          <td><?= fmt_date($h['due_date']) ?></td>
          <td><?= fmt_date($h['return_date']) ?></td>
          <td><?= $h['status'] === 'returned' ? '<span class="badge bg-success">Returned</span>' : '<span class="badge bg-warning text-dark">Issued</span>' ?></td>
          <td><?= $h['fine'] > 0 ? fmt_money($h['fine']) : '-' ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$history): ?><tr><td colspan="7" class="text-center text-muted py-4">No records found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
