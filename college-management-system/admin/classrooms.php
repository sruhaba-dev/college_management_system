<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$base = '..';
$page_title = 'Manage Classrooms';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $room = clean($_POST['room_no'] ?? '');
    $building = clean($_POST['building'] ?? '');
    $capacity = (int)($_POST['capacity'] ?? 40);

    if ($room === '') {
        set_flash('error', 'Room number is required.');
    } else {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE classrooms SET room_no=?, building=?, capacity=? WHERE id=?");
            $stmt->execute([$room, $building, $capacity, $id]);
            set_flash('success', 'Classroom updated.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO classrooms (room_no, building, capacity) VALUES (?,?,?)");
            $stmt->execute([$room, $building, $capacity]);
            set_flash('success', 'Classroom added.');
        }
    }
    redirect('classrooms.php');
}

if (isset($_GET['delete'])) {
    try {
        $pdo->prepare("DELETE FROM classrooms WHERE id=?")->execute([(int)$_GET['delete']]);
        set_flash('success', 'Classroom deleted.');
    } catch (PDOException $e) {
        set_flash('error', 'Cannot delete: classroom is used in the timetable.');
    }
    redirect('classrooms.php');
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM classrooms WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}
$rooms = $pdo->query("SELECT * FROM classrooms ORDER BY room_no")->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><?= $editRow ? 'Edit Classroom' : 'Add Classroom' ?></div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
          <div class="mb-3">
            <label class="form-label">Room Number</label>
            <input type="text" name="room_no" class="form-control" required value="<?= e($editRow['room_no'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Building</label>
            <input type="text" name="building" class="form-control" value="<?= e($editRow['building'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Capacity</label>
            <input type="number" name="capacity" min="1" class="form-control" value="<?= e($editRow['capacity'] ?? 40) ?>">
          </div>
          <button class="btn btn-primary w-100"><?= $editRow ? 'Update' : 'Save' ?></button>
          <?php if ($editRow): ?><a href="classrooms.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a><?php endif; ?>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">All Classrooms (<?= count($rooms) ?>)</div>
      <div class="card-body table-responsive">
        <table class="table table-hover">
          <thead><tr><th>Room No</th><th>Building</th><th>Capacity</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($rooms as $r): ?>
            <tr>
              <td><?= e($r['room_no']) ?></td>
              <td><?= e($r['building'] ?: '-') ?></td>
              <td><?= (int)$r['capacity'] ?></td>
              <td>
                <a href="?edit=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                <a href="?delete=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete this classroom?"><i class="fa-solid fa-trash"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rooms): ?><tr><td colspan="4" class="text-center text-muted py-4">No classrooms found.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
