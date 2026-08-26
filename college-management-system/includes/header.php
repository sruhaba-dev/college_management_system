<?php
/**
 * Shared header. Expects the including page to have already set:
 *   $base       - relative path back to project root ('.' or '..')
 *   $page_title - string shown in <title> and topbar
 * and to have called require_role() beforehand.
 */
$page_title = $page_title ?? APP_NAME;
$display_name = $_SESSION['name'] ?? $_SESSION['username'] ?? 'User';
$initials = strtoupper(substr($display_name, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($page_title) ?> | <?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="<?= $base ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="app-wrapper">
<?php require BASE_PATH . '/includes/sidebar.php'; ?>

<div class="main-content">
  <div class="topbar">
    <div class="d-flex align-items-center gap-3">
      <button id="sidebarToggle" class="btn btn-light border"><i class="fa-solid fa-bars"></i></button>
      <div>
        <div class="page-title h5 mb-0"><?= e($page_title) ?></div>
      </div>
    </div>
    <div class="user-chip dropdown">
      <a href="#" class="d-flex align-items-center gap-2 text-decoration-none text-dark dropdown-toggle" data-bs-toggle="dropdown">
        <div class="user-avatar"><?= e($initials) ?></div>
        <div class="d-none d-md-block">
          <div class="fw-semibold" style="font-size:.9rem;"><?= e($display_name) ?></div>
          <div class="text-muted text-capitalize" style="font-size:.75rem;"><?= e(current_role()) ?></div>
        </div>
      </a>
      <ul class="dropdown-menu dropdown-menu-end">
        <li><a class="dropdown-item" href="<?= $base ?>/<?= e(current_role()) ?>/profile.php"><i class="fa-solid fa-user me-2"></i>My Profile</a></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item text-danger" href="<?= $base ?>/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
      </ul>
    </div>
  </div>

  <div class="content-area">
    <?php render_flash(); ?>
