<?php
require_once __DIR__ . '/../config/config.php';
require_role('librarian');
$base = '..';
$page_title = 'Librarian Dashboard';

$totalBooks = $pdo->query("SELECT COALESCE(SUM(quantity),0) FROM books")->fetchColumn();
$issuedBooks = $pdo->query("SELECT COUNT(*) FROM book_issues WHERE status='issued'")->fetchColumn();
$returnedBooks = $pdo->query("SELECT COUNT(*) FROM book_issues WHERE status='returned'")->fetchColumn();
$overdueBooks = $pdo->query("SELECT COUNT(*) FROM book_issues WHERE status='issued' AND due_date < CURDATE()")->fetchColumn();
$pendingFines = $pdo->query("SELECT COALESCE(SUM(fine),0) FROM book_issues WHERE fine > 0 AND status='issued'")->fetchColumn();

$recentIssues = $pdo->query(
    "SELECT bi.*, b.title, s.name AS student_name FROM book_issues bi
     JOIN books b ON b.id = bi.book_id JOIN students s ON s.id = bi.student_id
     ORDER BY bi.issue_date DESC LIMIT 8"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-icon-blue"><i class="fa-solid fa-book"></i></div>
      <div><div class="stat-value"><?= (int)$totalBooks ?></div><div class="stat-label">Total Books</div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-icon-yellow"><i class="fa-solid fa-right-from-bracket"></i></div>
      <div><div class="stat-value"><?= (int)$issuedBooks ?></div><div class="stat-label">Issued Books</div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-icon-green"><i class="fa-solid fa-rotate-left"></i></div>
      <div><div class="stat-value"><?= (int)$returnedBooks ?></div><div class="stat-label">Returned Books</div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-icon-red"><i class="fa-solid fa-triangle-exclamation"></i></div>
      <div><div class="stat-value"><?= (int)$overdueBooks ?></div><div class="stat-label">Overdue Books</div></div></div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="stat-card">
      <div class="stat-icon bg-icon-cyan"><i class="fa-solid fa-coins"></i></div>
      <div><div class="stat-value" style="font-size:1.1rem;"><?= fmt_money($pendingFines) ?></div><div class="stat-label">Pending Fines</div></div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Recent Book Issues</div>
      <div class="card-body table-responsive">
        <table class="table table-sm">
          <thead><tr><th>Book</th><th>Student</th><th>Issue Date</th><th>Due Date</th><th>Status</th></tr></thead>
          <tbody>
          <?php foreach ($recentIssues as $i): ?>
            <tr>
              <td><?= e($i['title']) ?></td>
              <td><?= e($i['student_name']) ?></td>
              <td><?= fmt_date($i['issue_date']) ?></td>
              <td><?= fmt_date($i['due_date']) ?></td>
              <td><?= $i['status'] === 'returned' ? '<span class="badge bg-success">Returned</span>' : '<span class="badge bg-warning text-dark">Issued</span>' ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$recentIssues): ?><tr><td colspan="5" class="text-center text-muted py-4">No book issues yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
