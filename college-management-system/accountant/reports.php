<?php
require_once __DIR__ . '/../config/config.php';
require_role('accountant');
$base = '..';
$page_title = 'Fee Reports';

$byStatus = $pdo->query(
    "SELECT status, COUNT(*) cnt, COALESCE(SUM(amount_due),0) due, COALESCE(SUM(amount_paid),0) paid
     FROM fees GROUP BY status"
)->fetchAll();

$byMethod = $pdo->query(
    "SELECT method, COUNT(*) cnt, COALESCE(SUM(amount),0) total FROM payments GROUP BY method"
)->fetchAll();

$monthly = $pdo->query(
    "SELECT DATE_FORMAT(payment_date, '%Y-%m') ym, COALESCE(SUM(amount),0) total
     FROM payments GROUP BY ym ORDER BY ym DESC LIMIT 12"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">Fees by Status</div>
      <div class="card-body table-responsive">
        <table class="table table-hover">
          <thead><tr><th>Status</th><th>Count</th><th>Due</th><th>Paid</th></tr></thead>
          <tbody>
          <?php foreach ($byStatus as $r): ?>
            <tr><td class="text-capitalize"><?= e($r['status']) ?></td><td><?= (int)$r['cnt'] ?></td><td><?= fmt_money($r['due']) ?></td><td><?= fmt_money($r['paid']) ?></td></tr>
          <?php endforeach; ?>
          <?php if (!$byStatus): ?><tr><td colspan="4" class="text-center text-muted py-4">No data.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">Payments by Method</div>
      <div class="card-body table-responsive">
        <table class="table table-hover">
          <thead><tr><th>Method</th><th>Count</th><th>Total</th></tr></thead>
          <tbody>
          <?php foreach ($byMethod as $r): ?>
            <tr><td class="text-capitalize"><?= e(str_replace('_',' ',$r['method'])) ?></td><td><?= (int)$r['cnt'] ?></td><td><?= fmt_money($r['total']) ?></td></tr>
          <?php endforeach; ?>
          <?php if (!$byMethod): ?><tr><td colspan="3" class="text-center text-muted py-4">No data.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-12">
    <div class="card">
      <div class="card-header d-flex justify-content-between">
        <span>Monthly Collection (last 12 months)</span>
        <button class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print</button>
      </div>
      <div class="card-body table-responsive">
        <table class="table table-hover">
          <thead><tr><th>Month</th><th>Total Collected</th></tr></thead>
          <tbody>
          <?php foreach ($monthly as $m): ?>
            <tr><td><?= e($m['ym']) ?></td><td><?= fmt_money($m['total']) ?></td></tr>
          <?php endforeach; ?>
          <?php if (!$monthly): ?><tr><td colspan="2" class="text-center text-muted py-4">No data.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
