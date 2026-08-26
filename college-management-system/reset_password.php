<?php
require_once __DIR__ . '/config/config.php';

$token = clean($_GET['token'] ?? $_POST['token'] ?? '');
$errors = [];
$success = false;
$validToken = false;

if ($token === '') {
    $errors[] = 'Missing reset token.';
} else {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW() LIMIT 1");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    $validToken = (bool)$user;
    if (!$validToken) {
        $errors[] = 'This reset link is invalid or has expired. Please request a new one.';
    }
}

if ($validToken && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $upd = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
        $upd->execute([$hash, $user['id']]);
        log_activity($pdo, $user['id'], 'PASSWORD_RESET', 'User reset their password');
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password | <?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="./assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="auth-wrapper">
  <div class="auth-card row g-0" style="max-width:480px;">
    <div class="col-12 auth-form">
      <h4 class="fw-bold mb-1"><i class="fa-solid fa-lock me-1"></i> Reset Password</h4>

      <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= e($err) ?></div>
      <?php endforeach; ?>

      <?php if ($success): ?>
        <div class="alert alert-success">Your password has been updated successfully.</div>
        <a href="login.php" class="btn btn-primary w-100">Go to Login</a>
      <?php elseif ($validToken): ?>
        <form method="post">
          <input type="hidden" name="token" value="<?= e($token) ?>">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label">New Password</label>
            <input type="password" name="password" class="form-control" minlength="8" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control" minlength="8" required>
          </div>
          <button type="submit" class="btn btn-primary w-100 py-2">Update Password</button>
        </form>
      <?php else: ?>
        <a href="forgot_password.php" class="btn btn-primary w-100">Request a New Link</a>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>
