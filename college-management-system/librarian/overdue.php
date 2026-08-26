<?php
require_once __DIR__ . '/../config/config.php';
require_role('librarian');
$base = '..';
$page_title = 'Overdue Books';

$overdue = $pdo->query(
    "SELECT bi.*, b.title, s.name AS student_name, s.roll_no, s.phone,
      DATEDIFF(CURDATE(), bi.due_date) AS days_overdue
     FROM book_issues bi JOIN books b ON b.id = bi.book_id JOIN students s ON s.id = bi.student_id
     WHERE bi.status = 'issued' AND bi.due_date < CURDATE()
     ORDER BY bi.due_date"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="card">
  <div class="card-header">Overdue Books (<?= count($overdue) ?>)</div>
  <div class="card-body table-responsive">
    <table class="table table-hover">
      <thead><tr><th>Book</th><th>Student</th><th>Phone</th><th>Due Date</th><th>Days Overdue</th><th>Est. Fine</th></tr></thead>
      <tbody>
      <?php foreach ($overdue as $o): ?>
        <tr>
          <td><?= e($o['title']) ?></td>
          <td><?= e($o['student_name']) ?> (<?= e($o['roll_no']) ?>)</td>
          <td><?= e($o['phone'] ?: '-') ?></td>
          <td><?= fmt_date($o['due_date']) ?></td>
          <td><span class="badge bg-danger"><?= (int)$o['days_overdue'] ?> days</span></td>
          <td><?= fmt_money($o['days_overdue'] * 10) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$overdue): ?><tr><td colspan="6" class="text-center text-muted py-4">No overdue books. Great job!</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<p class="text-muted small mt-2">Fine estimate is calculated at Rs. 10/day and will be finalized upon return.</p>
<?php require BASE_PATH . '/includes/footer.php'; ?>
