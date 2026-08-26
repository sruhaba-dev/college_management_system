<?php
require_once __DIR__ . '/config/config.php';

if (is_logged_in()) {
    redirect(current_role() . '/dashboard.php');
}

$resetLink = null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = clean($_POST['email'] ?? '');

    if ($email === '') {
        $errors[] = 'Please enter your registered email address.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Always show a generic success message (avoid leaking which emails exist),
        // but only actually generate a token when the account is real.
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $upd = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
            $upd->execute([$token, $expires, $user['id']]);

            // In production this link would be emailed to the user via PHP mail()/PHPMailer/SMTP.
            // For this demo/XAMPP environment we surface it directly on screen instead.
            $resetLink = 'reset_password.php?token=' . $token;
        }
        set_flash('success', 'If that email is registered, a password reset link has been generated below.');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password | <?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="./assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="auth-wrapper">
  <div class="auth-card row g-0" style="max-width:480px;">
    <div class="col-12 auth-form">
      <h4 class="fw-bold mb-1"><i class="fa-solid fa-key me-1"></i> Forgot Password</h4>
      <p class="text-muted mb-4">Enter your account email to receive a password reset link.</p>

      <?php render_flash(); ?>
      <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= e($err) ?></div>
      <?php endforeach; ?>

      <?php if ($resetLink): ?>
        <div class="alert alert-info">
          Demo mode: no mail server is configured, so here is your reset link -<br>
          <a href="<?= e($resetLink) ?>"><?= e($resetLink) ?></a>
        </div>
      <?php endif; ?>

      <form method="post">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" required autofocus>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2">Send Reset Link</button>
        <a href="login.php" class="btn btn-link w-100 mt-2">Back to Login</a>
      </form>
    </div>
  </div>
</div>
</body>
</html>
