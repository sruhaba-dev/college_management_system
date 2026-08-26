<?php
require_once __DIR__ . '/../config/config.php';
require_role('student');
$base = '..';
$page_title = 'Library';

$studentId = $_SESSION['profile_id'];

$issues = $pdo->prepare(
    "SELECT bi.*, b.title, b.author FROM book_issues bi JOIN books b ON b.id = bi.book_id
     WHERE bi.student_id = ? ORDER BY bi.issue_date DESC"
);
$issues->execute([$studentId]);
$issues = $issues->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="card">
  <div class="card-header">My Borrowing History (<?= count($issues) ?>)</div>
  <div class="card-body table-responsive">
    <table class="table table-hover">
      <thead><tr><th>Book</th><th>Author</th><th>Issue Date</th><th>Due Date</th><th>Return Date</th><th>Status</th><th>Fine</th></tr></thead>
      <tbody>
      <?php foreach ($issues as $i):
        $overdue = $i['status'] === 'issued' && strtotime($i['due_date']) < time(); ?>
        <tr>
          <td><?= e($i['title']) ?></td>
          <td><?= e($i['author'] ?: '-') ?></td>
          <td><?= fmt_date($i['issue_date']) ?></td>
          <td><?= fmt_date($i['due_date']) ?></td>
          <td><?= fmt_date($i['return_date']) ?></td>
          <td>
            <?php if ($i['status'] === 'returned'): ?>
              <span class="badge bg-success">Returned</span>
            <?php elseif ($overdue): ?>
              <span class="badge bg-danger">Overdue</span>
            <?php else: ?>
              <span class="badge bg-warning text-dark">Issued</span>
            <?php endif; ?>
          </td>
          <td><?= $i['fine'] > 0 ? fmt_money($i['fine']) : '-' ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$issues): ?><tr><td colspan="7" class="text-center text-muted py-4">No borrowing history yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
