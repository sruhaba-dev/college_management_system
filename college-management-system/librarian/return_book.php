<?php
require_once __DIR__ . '/../config/config.php';
require_role('librarian');
$base = '..';
$page_title = 'Return Book';

const FINE_PER_DAY = 10.0; // Rs. 10 per day overdue

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'return') {
    verify_csrf();
    $issueId = (int)($_POST['issue_id'] ?? 0);
    $returnDate = clean($_POST['return_date'] ?? date('Y-m-d'));

    $stmt = $pdo->prepare("SELECT * FROM book_issues WHERE id = ? AND status = 'issued'");
    $stmt->execute([$issueId]);
    $issue = $stmt->fetch();

    if (!$issue) {
        set_flash('error', 'Invalid or already-returned book issue.');
    } else {
        $daysLate = max(0, (strtotime($returnDate) - strtotime($issue['due_date'])) / 86400);
        $fine = round($daysLate * FINE_PER_DAY, 2);

        try {
            $pdo->beginTransaction();
            $pdo->prepare(
                "UPDATE book_issues SET return_date = ?, fine = ?, status = 'returned' WHERE id = ?"
            )->execute([$returnDate, $fine, $issueId]);
            $pdo->prepare("UPDATE books SET available = available + 1 WHERE id = ?")->execute([$issue['book_id']]);
            $pdo->commit();
            $msg = 'Book returned successfully.' . ($fine > 0 ? " Fine due: " . fmt_money($fine) : '');
            set_flash('success', $msg);
            log_activity($pdo, current_user_id(), 'BOOK_RETURN', "Returned book issue $issueId, fine: $fine");
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('error', 'Failed to process return: ' . $e->getMessage());
        }
    }
    redirect('return_book.php');
}

$issuedBooks = $pdo->query(
    "SELECT bi.*, b.title, s.name AS student_name, s.roll_no
     FROM book_issues bi JOIN books b ON b.id = bi.book_id JOIN students s ON s.id = bi.student_id
     WHERE bi.status = 'issued' ORDER BY bi.due_date"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="card">
  <div class="card-header">Books Currently Issued (<?= count($issuedBooks) ?>)</div>
  <div class="card-body table-responsive">
    <table class="table table-hover">
      <thead><tr><th>Book</th><th>Student</th><th>Issue Date</th><th>Due Date</th><th>Status</th><th>Return</th></tr></thead>
      <tbody>
      <?php foreach ($issuedBooks as $i):
        $overdue = strtotime($i['due_date']) < time(); ?>
        <tr>
          <td><?= e($i['title']) ?></td>
          <td><?= e($i['student_name']) ?> (<?= e($i['roll_no']) ?>)</td>
          <td><?= fmt_date($i['issue_date']) ?></td>
          <td><?= fmt_date($i['due_date']) ?></td>
          <td><?= $overdue ? '<span class="badge bg-danger">Overdue</span>' : '<span class="badge bg-success">On Time</span>' ?></td>
          <td>
            <form method="post" class="d-flex gap-1">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="return">
              <input type="hidden" name="issue_id" value="<?= (int)$i['id'] ?>">
              <input type="date" name="return_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" style="max-width:150px;">
              <button class="btn btn-sm btn-primary" data-confirm="Confirm return of this book?">Return</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$issuedBooks): ?><tr><td colspan="6" class="text-center text-muted py-4">No books currently issued.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<p class="text-muted small mt-2">Fine is calculated automatically at Rs. 10 per day overdue based on the return date entered.</p>
<?php require BASE_PATH . '/includes/footer.php'; ?>
