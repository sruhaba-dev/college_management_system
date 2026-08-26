<?php
require_once __DIR__ . '/../config/config.php';
require_role('accountant');
$base = '..';
$page_title = 'My Profile';

$profileId = $_SESSION['profile_id'];
$stmt = $pdo->prepare("SELECT a.*, u.username FROM accountants a JOIN users u ON u.id = a.user_id WHERE a.id = ?");
$stmt->execute([$profileId]);
$profile = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $phone = clean($_POST['phone'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    $pdo->prepare("UPDATE accountants SET phone=? WHERE id=?")->execute([$phone, $profileId]);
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
      <div class="card-header">Accountant Profile</div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <div class="mb-2"><label class="form-label">Username</label><input class="form-control" value="<?= e($profile['username']) ?>" disabled></div>
          <div class="mb-2"><label class="form-label">Full Name</label><input class="form-control" value="<?= e($profile['name']) ?>" disabled></div>
          <div class="mb-2"><label class="form-label">Email</label><input class="form-control" value="<?= e($profile['email']) ?>" disabled></div>
          <div class="mb-3"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= e($profile['phone']) ?>"></div>
          <div class="mb-3"><label class="form-label">New Password <span class="text-muted small">(leave blank to keep current)</span></label>
            <input type="password" name="password" class="form-control" minlength="8"></div>
          <button class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i> Save Changes</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
