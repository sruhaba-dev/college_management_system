<?php
require_once __DIR__ . '/../config/config.php';
require_role('librarian');
$base = '..';
$page_title = 'Issue Book';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'issue') {
    verify_csrf();
    $bookId = (int)($_POST['book_id'] ?? 0);
    $studentId = (int)($_POST['student_id'] ?? 0);
    $issueDate = clean($_POST['issue_date'] ?? date('Y-m-d'));
    $dueDate = clean($_POST['due_date'] ?? '');

    $stmt = $pdo->prepare("SELECT available FROM books WHERE id = ?");
    $stmt->execute([$bookId]);
    $available = (int)$stmt->fetchColumn();

    if (!$bookId || !$studentId || !$dueDate) {
        set_flash('error', 'Please fill in all required fields.');
    } elseif ($available < 1) {
        set_flash('error', 'This book has no available copies right now.');
    } else {
        try {
            $pdo->beginTransaction();
            $pdo->prepare(
                "INSERT INTO book_issues (book_id, student_id, issue_date, due_date, status, issued_by) VALUES (?,?,?,?,'issued',?)"
            )->execute([$bookId, $studentId, $issueDate, $dueDate, current_user_id()]);
            $pdo->prepare("UPDATE books SET available = available - 1 WHERE id = ?")->execute([$bookId]);
            $pdo->commit();
            set_flash('success', 'Book issued successfully.');
            log_activity($pdo, current_user_id(), 'BOOK_ISSUE', "Issued book $bookId to student $studentId");
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('error', 'Failed to issue book: ' . $e->getMessage());
        }
    }
    redirect('issue_book.php');
}

$books = $pdo->query("SELECT id, title, available FROM books WHERE available > 0 ORDER BY title")->fetchAll();
$students = $pdo->query("SELECT id, name, roll_no FROM students ORDER BY name")->fetchAll();

$recentIssues = $pdo->query(
    "SELECT bi.*, b.title, s.name AS student_name FROM book_issues bi
     JOIN books b ON b.id = bi.book_id JOIN students s ON s.id = bi.student_id
     WHERE bi.status = 'issued' ORDER BY bi.issue_date DESC LIMIT 10"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Issue a Book</div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="issue">
          <div class="mb-2"><label class="form-label">Book</label>
            <select name="book_id" class="form-select" required>
              <option value="">Select book</option>
              <?php foreach ($books as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['title']) ?> (<?= (int)$b['available'] ?> available)</option><?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Student</label>
            <select name="student_id" class="form-select" required>
              <option value="">Select student</option>
              <?php foreach ($students as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?> (<?= e($s['roll_no']) ?>)</option><?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Issue Date</label>
            <input type="date" name="issue_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
          <div class="mb-3"><label class="form-label">Due Date</label>
            <input type="date" name="due_date" class="form-control" value="<?= date('Y-m-d', strtotime('+14 days')) ?>" required></div>
          <button class="btn btn-primary w-100"><i class="fa-solid fa-right-from-bracket me-1"></i> Issue Book</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Currently Issued (last 10)</div>
      <div class="card-body table-responsive">
        <table class="table table-hover">
          <thead><tr><th>Book</th><th>Student</th><th>Issue Date</th><th>Due Date</th></tr></thead>
          <tbody>
          <?php foreach ($recentIssues as $i): ?>
            <tr><td><?= e($i['title']) ?></td><td><?= e($i['student_name']) ?></td><td><?= fmt_date($i['issue_date']) ?></td><td><?= fmt_date($i['due_date']) ?></td></tr>
          <?php endforeach; ?>
          <?php if (!$recentIssues): ?><tr><td colspan="4" class="text-center text-muted py-4">No books currently issued.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
