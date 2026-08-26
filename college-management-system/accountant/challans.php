<?php
require_once __DIR__ . '/../config/config.php';
require_role('accountant');
$base = '..';
$page_title = 'Generate Fee Challan';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'generate') {
    verify_csrf();
    $studentId = (int)($_POST['student_id'] ?? 0);
    $structureId = (int)($_POST['fee_structure_id'] ?? 0);
    $sessionId = (int)($_POST['session_id'] ?? 0) ?: null;
    $dueDate = clean($_POST['due_date'] ?? '');

    if (!$studentId || !$structureId || !$dueDate) {
        set_flash('error', 'Please fill in all required fields.');
    } else {
        $stmt = $pdo->prepare("SELECT total FROM fee_structures WHERE id = ?");
        $stmt->execute([$structureId]);
        $amount = (float)$stmt->fetchColumn();

        $challanNo = generate_code('CH');
        $stmt = $pdo->prepare(
            "INSERT INTO fees (student_id, fee_structure_id, session_id, challan_no, amount_due, amount_paid, status, due_date)
             VALUES (?,?,?,?,?,0,'unpaid',?)"
        );
        $stmt->execute([$studentId, $structureId, $sessionId, $challanNo, $amount, $dueDate]);
        set_flash('success', "Challan $challanNo generated successfully for " . fmt_money($amount) . ".");
        log_activity($pdo, current_user_id(), 'CHALLAN_GENERATE', "Generated challan $challanNo for student $studentId");
    }
    redirect('challans.php');
}

$students = $pdo->query("SELECT id, name, roll_no FROM students ORDER BY name")->fetchAll();
$structures = $pdo->query("SELECT id, title, total FROM fee_structures ORDER BY title")->fetchAll();
$sessionsList = $pdo->query("SELECT id, name FROM academic_sessions ORDER BY start_date DESC")->fetchAll();

$recentChallans = $pdo->query(
    "SELECT f.*, s.name AS student_name, s.roll_no FROM fees f JOIN students s ON s.id = f.student_id
     ORDER BY f.created_at DESC LIMIT 15"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Generate New Challan</div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="generate">
          <div class="mb-2"><label class="form-label">Student</label>
            <select name="student_id" class="form-select" required>
              <option value="">Select student</option>
              <?php foreach ($students as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?> (<?= e($s['roll_no']) ?>)</option><?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Fee Structure</label>
            <select name="fee_structure_id" class="form-select" required>
              <option value="">Select fee structure</option>
              <?php foreach ($structures as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['title']) ?> (<?= fmt_money($s['total']) ?>)</option><?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Academic Session</label>
            <select name="session_id" class="form-select">
              <option value="">—</option>
              <?php foreach ($sessionsList as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
            </select></div>
          <div class="mb-3"><label class="form-label">Due Date</label>
            <input type="date" name="due_date" class="form-control" required></div>
          <button class="btn btn-primary w-100"><i class="fa-solid fa-file-invoice me-1"></i> Generate Challan</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Recently Generated Challans</div>
      <div class="card-body table-responsive">
        <table class="table table-hover">
          <thead><tr><th>Challan#</th><th>Student</th><th>Amount</th><th>Status</th><th>Due Date</th></tr></thead>
          <tbody>
          <?php foreach ($recentChallans as $c):
            $badges = ['paid'=>'success','partial'=>'warning','unpaid'=>'danger']; ?>
            <tr>
              <td><?= e($c['challan_no']) ?></td>
              <td><?= e($c['student_name']) ?> <span class="text-muted small">(<?= e($c['roll_no']) ?>)</span></td>
              <td><?= fmt_money($c['amount_due']) ?></td>
              <td><span class="badge bg-<?= $badges[$c['status']] ?>"><?= ucfirst($c['status']) ?></span></td>
              <td><?= fmt_date($c['due_date']) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$recentChallans): ?><tr><td colspan="5" class="text-center text-muted py-4">No challans generated yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
