<?php
require_once __DIR__ . '/../config/config.php';
require_role('accountant');
$base = '..';
$page_title = 'Pending Fees';

$fees = $pdo->query(
    "SELECT f.*, s.name AS student_name, s.roll_no, s.phone FROM fees f
     JOIN students s ON s.id = f.student_id
     WHERE f.status != 'paid' ORDER BY f.due_date"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>Pending Fee Challans (<?= count($fees) ?>)</span>
    <input type="text" class="form-control form-control-sm w-auto" placeholder="Search..." data-table-search="#pendingTable">
  </div>
  <div class="card-body table-responsive">
    <table class="table table-hover" id="pendingTable">
      <thead><tr><th>Challan#</th><th>Student</th><th>Phone</th><th>Due</th><th>Paid</th><th>Balance</th><th>Status</th><th>Due Date</th></tr></thead>
      <tbody>
      <?php foreach ($fees as $f): ?>
        <tr>
          <td><?= e($f['challan_no']) ?></td>
          <td><?= e($f['student_name']) ?> <span class="text-muted small">(<?= e($f['roll_no']) ?>)</span></td>
          <td><?= e($f['phone'] ?: '-') ?></td>
          <td><?= fmt_money($f['amount_due']) ?></td>
          <td><?= fmt_money($f['amount_paid']) ?></td>
          <td><strong><?= fmt_money($f['amount_due'] - $f['amount_paid']) ?></strong></td>
          <td><span class="badge bg-<?= $f['status']==='partial'?'warning':'danger' ?>"><?= ucfirst($f['status']) ?></span></td>
          <td><?= fmt_date($f['due_date']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$fees): ?><tr><td colspan="8" class="text-center text-muted py-4">No pending fees. All challans are paid.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
