<?php
require_once __DIR__ . '/../config/config.php';
require_role('accountant');
$base = '..';
$page_title = 'Accountant Dashboard';

$summary = $pdo->query(
    "SELECT COALESCE(SUM(amount_due),0) total_due, COALESCE(SUM(amount_paid),0) total_paid FROM fees"
)->fetch();

$recentPayments = $pdo->query(
    "SELECT p.*, s.name AS student_name, s.roll_no FROM payments p
     JOIN students s ON s.id = p.student_id ORDER BY p.created_at DESC LIMIT 8"
)->fetchAll();

$pendingCount = $pdo->query("SELECT COUNT(*) FROM fees WHERE status != 'paid'")->fetchColumn();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-icon-blue"><i class="fa-solid fa-file-invoice-dollar"></i></div>
      <div><div class="stat-value" style="font-size:1.1rem;"><?= fmt_money($summary['total_due']) ?></div><div class="stat-label">Total Fees</div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-icon-green"><i class="fa-solid fa-sack-dollar"></i></div>
      <div><div class="stat-value" style="font-size:1.1rem;"><?= fmt_money($summary['total_paid']) ?></div><div class="stat-label">Collected Fees</div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-icon-red"><i class="fa-solid fa-hourglass-half"></i></div>
      <div><div class="stat-value" style="font-size:1.1rem;"><?= fmt_money($summary['total_due'] - $summary['total_paid']) ?></div><div class="stat-label">Pending Fees</div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-icon-yellow"><i class="fa-solid fa-file-invoice"></i></div>
      <div><div class="stat-value"><?= (int)$pendingCount ?></div><div class="stat-label">Unpaid Challans</div></div></div>
  </div>
</div>

<div class="card">
  <div class="card-header">Recent Payments</div>
  <div class="card-body table-responsive">
    <table class="table table-hover">
      <thead><tr><th>Receipt#</th><th>Student</th><th>Amount</th><th>Method</th><th>Date</th></tr></thead>
      <tbody>
      <?php foreach ($recentPayments as $p): ?>
        <tr>
          <td><?= e($p['receipt_no']) ?></td>
          <td><?= e($p['student_name']) ?> <span class="text-muted small">(<?= e($p['roll_no']) ?>)</span></td>
          <td><?= fmt_money($p['amount']) ?></td>
          <td class="text-capitalize"><?= e(str_replace('_',' ', $p['method'])) ?></td>
          <td><?= fmt_date($p['payment_date']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$recentPayments): ?><tr><td colspan="5" class="text-center text-muted py-4">No payments recorded yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
