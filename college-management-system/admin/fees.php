<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$base = '..';
$page_title = 'Fees Overview';

$summary = $pdo->query(
    "SELECT COUNT(*) total_challans, COALESCE(SUM(amount_due),0) total_due,
            COALESCE(SUM(amount_paid),0) total_paid
     FROM fees"
)->fetch();

$fees = $pdo->query(
    "SELECT f.*, s.name AS student_name, s.roll_no
     FROM fees f JOIN students s ON s.id = f.student_id
     ORDER BY f.created_at DESC"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3 mb-3">
  <div class="col-md-4">
    <div class="stat-card"><div class="stat-icon bg-icon-blue"><i class="fa-solid fa-file-invoice"></i></div>
      <div><div class="stat-value"><?= (int)$summary['total_challans'] ?></div><div class="stat-label">Total Challans</div></div></div>
  </div>
  <div class="col-md-4">
    <div class="stat-card"><div class="stat-icon bg-icon-green"><i class="fa-solid fa-sack-dollar"></i></div>
      <div><div class="stat-value" style="font-size:1.1rem;"><?= fmt_money($summary['total_paid']) ?></div><div class="stat-label">Total Collected</div></div></div>
  </div>
  <div class="col-md-4">
    <div class="stat-card"><div class="stat-icon bg-icon-red"><i class="fa-solid fa-hourglass-half"></i></div>
      <div><div class="stat-value" style="font-size:1.1rem;"><?= fmt_money($summary['total_due'] - $summary['total_paid']) ?></div><div class="stat-label">Total Pending</div></div></div>
  </div>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>All Fee Challans (<?= count($fees) ?>)</span>
    <input type="text" class="form-control form-control-sm w-auto" placeholder="Search..." data-table-search="#feeTable">
  </div>
  <div class="card-body table-responsive">
    <table class="table table-hover" id="feeTable">
      <thead><tr><th>Challan#</th><th>Student</th><th>Due</th><th>Paid</th><th>Status</th><th>Due Date</th></tr></thead>
      <tbody>
      <?php foreach ($fees as $f): ?>
        <tr>
          <td><?= e($f['challan_no']) ?></td>
          <td><?= e($f['student_name']) ?> <span class="text-muted small">(<?= e($f['roll_no']) ?>)</span></td>
          <td><?= fmt_money($f['amount_due']) ?></td>
          <td><?= fmt_money($f['amount_paid']) ?></td>
          <td>
            <?php $badges = ['paid'=>'success','partial'=>'warning','unpaid'=>'danger']; ?>
            <span class="badge bg-<?= $badges[$f['status']] ?>"><?= ucfirst($f['status']) ?></span>
          </td>
          <td><?= fmt_date($f['due_date']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$fees): ?><tr><td colspan="6" class="text-center text-muted py-4">No fee records found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<p class="text-muted small mt-2">Fee structures, challan generation and payment recording are managed by the Accountant role.</p>
<?php require BASE_PATH . '/includes/footer.php'; ?>
