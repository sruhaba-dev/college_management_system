<?php
require_once __DIR__ . '/../config/config.php';
require_role('teacher');
$base = '..';
$page_title = 'My Profile';

$teacherId = $_SESSION['profile_id'];
$stmt = $pdo->prepare("SELECT t.*, u.username FROM teachers t JOIN users u ON u.id = t.user_id WHERE t.id = ?");
$stmt->execute([$teacherId]);
$teacher = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $phone = clean($_POST['phone'] ?? '');
    $address = clean($_POST['address'] ?? '');
    $qualification = clean($_POST['qualification'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    $pdo->prepare("UPDATE teachers SET phone=?, address=?, qualification=? WHERE id=?")
        ->execute([$phone, $address, $qualification, $teacherId]);

    if ($password !== '') {
        $pdo->prepare("UPDATE users SET password=? WHERE id=?")
            ->execute([password_hash($password, PASSWORD_DEFAULT), current_user_id()]);
    }
    set_flash('success', 'Profile updated successfully.');
    redirect('profile.php');
}

require BASE_PATH . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">Teacher Profile</div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <div class="row g-2">
            <div class="col-md-6 mb-2"><label class="form-label">Employee ID</label><input class="form-control" value="<?= e($teacher['employee_id']) ?>" disabled></div>
            <div class="col-md-6 mb-2"><label class="form-label">Username</label><input class="form-control" value="<?= e($teacher['username']) ?>" disabled></div>
          </div>
          <div class="mb-2"><label class="form-label">Full Name</label><input class="form-control" value="<?= e($teacher['name']) ?>" disabled></div>
          <div class="mb-2"><label class="form-label">Email</label><input class="form-control" value="<?= e($teacher['email']) ?>" disabled></div>
          <div class="mb-2"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= e($teacher['phone']) ?>"></div>
          <div class="mb-2"><label class="form-label">Qualification</label><input type="text" name="qualification" class="form-control" value="<?= e($teacher['qualification']) ?>"></div>
          <div class="mb-3"><label class="form-label">Address</label><input type="text" name="address" class="form-control" value="<?= e($teacher['address']) ?>"></div>
          <div class="mb-3"><label class="form-label">New Password <span class="text-muted small">(leave blank to keep current)</span></label>
            <input type="password" name="password" class="form-control" minlength="8"></div>
          <button class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i> Save Changes</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
