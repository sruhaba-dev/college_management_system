<?php
require_once __DIR__ . '/../config/config.php';
require_role('accountant');
$base = '..';
$page_title = 'Record Payment';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'pay') {
    verify_csrf();
    $feeId = (int)($_POST['fee_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $method = clean($_POST['method'] ?? 'cash');
    $paymentDate = clean($_POST['payment_date'] ?? date('Y-m-d'));

    $stmt = $pdo->prepare("SELECT * FROM fees WHERE id = ?");
    $stmt->execute([$feeId]);
    $fee = $stmt->fetch();

    if (!$fee) {
        set_flash('error', 'Invalid fee challan selected.');
    } elseif ($amount <= 0) {
        set_flash('error', 'Payment amount must be greater than zero.');
    } elseif ($amount > ($fee['amount_due'] - $fee['amount_paid'])) {
        set_flash('error', 'Payment amount exceeds the outstanding balance.');
    } else {
        try {
            $pdo->beginTransaction();
            $receiptNo = generate_code('RCPT');
            $pdo->prepare(
                "INSERT INTO payments (fee_id, student_id, amount, payment_date, method, received_by, receipt_no)
                 VALUES (?,?,?,?,?,?,?)"
            )->execute([$feeId, $fee['student_id'], $amount, $paymentDate, $method, current_user_id(), $receiptNo]);

            $newPaid = $fee['amount_paid'] + $amount;
            $status = $newPaid >= $fee['amount_due'] ? 'paid' : 'partial';
            $pdo->prepare("UPDATE fees SET amount_paid = ?, status = ? WHERE id = ?")
                ->execute([$newPaid, $status, $feeId]);

            $pdo->commit();
            set_flash('success', "Payment recorded successfully. Receipt: $receiptNo");
            log_activity($pdo, current_user_id(), 'PAYMENT_RECORD', "Recorded payment $receiptNo for fee $feeId");
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('error', 'Failed to record payment: ' . $e->getMessage());
        }
    }
    redirect('payments.php');
}

$unpaidFees = $pdo->query(
    "SELECT f.*, s.name AS student_name, s.roll_no FROM fees f JOIN students s ON s.id = f.student_id
     WHERE f.status != 'paid' ORDER BY f.due_date"
)->fetchAll();

$recentPayments = $pdo->query(
    "SELECT p.*, s.name AS student_name, s.roll_no, f.challan_no FROM payments p
     JOIN students s ON s.id = p.student_id JOIN fees f ON f.id = p.fee_id
     ORDER BY p.created_at DESC LIMIT 15"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header">Record New Payment</div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="pay">
          <div class="mb-2"><label class="form-label">Outstanding Challan</label>
            <select name="fee_id" class="form-select" required>
              <option value="">Select challan</option>
              <?php foreach ($unpaidFees as $f): ?>
                <option value="<?= (int)$f['id'] ?>">
                  <?= e($f['challan_no']) ?> - <?= e($f['student_name']) ?> (Balance: <?= fmt_money($f['amount_due'] - $f['amount_paid']) ?>)
                </option>
              <?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Amount</label>
            <input type="number" step="0.01" min="0.01" name="amount" class="form-control" required></div>
          <div class="mb-2"><label class="form-label">Payment Method</label>
            <select name="method" class="form-select">
              <option value="cash">Cash</option>
              <option value="bank_transfer">Bank Transfer</option>
              <option value="card">Card</option>
              <option value="online">Online</option>
            </select></div>
          <div class="mb-3"><label class="form-label">Payment Date</label>
            <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
          <button class="btn btn-primary w-100"><i class="fa-solid fa-money-bill-transfer me-1"></i> Record Payment</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">Recent Payments</div>
      <div class="card-body table-responsive">
        <table class="table table-hover">
          <thead><tr><th>Receipt#</th><th>Challan#</th><th>Student</th><th>Amount</th><th>Date</th></tr></thead>
          <tbody>
          <?php foreach ($recentPayments as $p): ?>
            <tr>
              <td><?= e($p['receipt_no']) ?></td>
              <td><?= e($p['challan_no']) ?></td>
              <td><?= e($p['student_name']) ?> <span class="text-muted small">(<?= e($p['roll_no']) ?>)</span></td>
              <td><?= fmt_money($p['amount']) ?></td>
              <td><?= fmt_date($p['payment_date']) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$recentPayments): ?><tr><td colspan="5" class="text-center text-muted py-4">No payments recorded yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
