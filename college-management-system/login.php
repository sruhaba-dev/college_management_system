<?php
require_once __DIR__ . '/config/config.php';

if (is_logged_in()) {
    redirect(current_role() . '/dashboard.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $identity  = clean($_POST['identity'] ?? '');
    $password  = (string)($_POST['password'] ?? '');

    if ($identity === '' || $password === '') {
        $errors[] = 'Please enter both username/email and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) LIMIT 1");
        $stmt->execute([$identity, $identity]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $errors[] = 'Invalid credentials. Please try again.';
        } elseif ($user['status'] !== 'active') {
            $errors[] = 'Your account has been deactivated. Please contact the administrator.';
        } else {
            // Fetch display name from the role-specific profile table.
            $name = $user['username'];
            $profileTables = [
                'admin'      => null,
                'teacher'    => 'teachers',
                'student'    => 'students',
                'accountant' => 'accountants',
                'librarian'  => 'librarians',
            ];
            $table = $profileTables[$user['role']] ?? null;
            $profileId = null;
            if ($table) {
                $ps = $pdo->prepare("SELECT id, name FROM $table WHERE user_id = ? LIMIT 1");
                $ps->execute([$user['id']]);
                if ($row = $ps->fetch()) {
                    $name = $row['name'];
                    $profileId = (int)$row['id'];
                }
            } else {
                $name = 'Administrator';
            }

            session_regenerate_id(true);
            $_SESSION['user_id']    = (int)$user['id'];
            $_SESSION['username']   = $user['username'];
            $_SESSION['role']       = $user['role'];
            $_SESSION['name']       = $name;
            $_SESSION['profile_id'] = $profileId;

            log_activity($pdo, $user['id'], 'LOGIN', $user['username'] . ' logged in');
            set_flash('success', 'Welcome back, ' . $name . '!');
            redirect($user['role'] . '/dashboard.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | <?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="./assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="auth-wrapper">
  <div class="auth-card row g-0">
    <div class="col-md-5 auth-side d-none d-md-flex flex-column justify-content-center">
      <i class="fa-solid fa-graduation-cap fa-3x mb-3"></i>
      <h3 class="fw-bold"><?= e(APP_NAME) ?></h3>
      <p class="opacity-75">A complete academic management platform for students, faculty and staff.</p>
      <hr class="opacity-25">
      <p class="mb-2 small fw-semibold">Demo Accounts (password: <code class="text-warning">Passw0rd!</code>)</p>
      <div>
        <span class="demo-account-badge">admin</span>
        <span class="demo-account-badge">jteacher</span>
        <span class="demo-account-badge">astudent</span>
        <span class="demo-account-badge">accountant</span>
        <span class="demo-account-badge">librarian</span>
      </div>
    </div>
    <div class="col-md-7 auth-form">
      <h4 class="fw-bold mb-1">Sign In</h4>
      <p class="text-muted mb-4">Enter your credentials to access your dashboard.</p>

      <?php render_flash(); ?>
      <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= e($err) ?></div>
      <?php endforeach; ?>

      <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Username or Email</label>
          <input type="text" name="identity" class="form-control" required autofocus value="<?= e($_POST['identity'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-3">
          <a href="forgot_password.php" class="small">Forgot password?</a>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2">
          <i class="fa-solid fa-right-to-bracket me-1"></i> Login
        </button>
      </form>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
