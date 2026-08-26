<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$base = '..';
$page_title = 'My Profile';

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([current_user_id()]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = clean($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($email === '') {
        set_flash('error', 'Email is required.');
    } else {
        if ($password !== '') {
            $pdo->prepare("UPDATE users SET email=?, password=? WHERE id=?")
                ->execute([$email, password_hash($password, PASSWORD_DEFAULT), current_user_id()]);
        } else {
            $pdo->prepare("UPDATE users SET email=? WHERE id=?")->execute([$email, current_user_id()]);
        }
        set_flash('success', 'Profile updated successfully.');
    }
    redirect('profile.php');
}

require BASE_PATH . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">Administrator Profile</div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <div class="mb-3"><label class="form-label">Username</label>
            <input type="text" class="form-control" value="<?= e($user['username']) ?>" disabled></div>
          <div class="mb-3"><label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required value="<?= e($user['email']) ?>"></div>
          <div class="mb-3"><label class="form-label">New Password <span class="text-muted small">(leave blank to keep current)</span></label>
            <input type="password" name="password" class="form-control" minlength="8"></div>
          <button class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i> Save Changes</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
