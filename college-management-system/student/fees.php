<?php
require_once __DIR__ . '/../config/config.php';
require_role('student');
$base = '..';
$page_title = 'Fees';

$studentId = $_SESSION['profile_id'];

$fees = $pdo->prepare("SELECT * FROM fees WHERE student_id = ? ORDER BY created_at DESC");
$fees->execute([$studentId]);
$fees = $fees->fetchAll();

$payments = $pdo->prepare(
    "SELECT p.*, f.challan_no FROM payments p JOIN fees f ON f.id = p.fee_id
     WHERE p.student_id = ? ORDER BY p.payment_date DESC"
);
$payments->execute([$studentId]);
$payments = $payments->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="card mb-3">
  <div class="card-header">Fee Challans</div>
  <div class="card-body table-responsive">
    <table class="table table-hover">
      <thead><tr><th>Challan#</th><th>Amount Due</th><th>Amount Paid</th><th>Balance</th><th>Status</th><th>Due Date</th></tr></thead>
      <tbody>
      <?php foreach ($fees as $f):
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
      <?php if (!$fees): ?><tr><td colspan="6" class="text-center text-muted py-4">No fee challans generated yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header">Payment History</div>
  <div class="card-body table-responsive">
    <table class="table table-sm">
      <thead><tr><th>Receipt#</th><th>Challan#</th><th>Amount</th><th>Method</th><th>Date</th></tr></thead>
      <tbody>
      <?php foreach ($payments as $p): ?>
        <tr>
          <td><?= e($p['receipt_no']) ?></td>
          <td><?= e($p['challan_no']) ?></td>
          <td><?= fmt_money($p['amount']) ?></td>
          <td class="text-capitalize"><?= e(str_replace('_',' ', $p['method'])) ?></td>
          <td><?= fmt_date($p['payment_date']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$payments): ?><tr><td colspan="5" class="text-center text-muted py-4">No payments recorded yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
