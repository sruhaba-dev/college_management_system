<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$base = '..';
$page_title = 'Manage Notices';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    verify_csrf();
    $title = clean($_POST['title'] ?? '');
    $content = clean($_POST['content'] ?? '');
    $roleTarget = clean($_POST['role_target'] ?? 'all');
    $important = isset($_POST['is_important']) ? 1 : 0;

    if ($title === '' || $content === '') {
        set_flash('error', 'Title and content are required.');
    } else {
        $stmt = $pdo->prepare("INSERT INTO notices (title, content, posted_by, role_target, is_important) VALUES (?,?,?,?,?)");
        $stmt->execute([$title, $content, current_user_id(), $roleTarget, $important]);
        set_flash('success', 'Notice posted.');
        log_activity($pdo, current_user_id(), 'NOTICE_POST', "Posted notice: $title");
    }
    redirect('notices.php');
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM notices WHERE id=?")->execute([(int)$_GET['delete']]);
    set_flash('success', 'Notice deleted.');
    redirect('notices.php');
}

$notices = $pdo->query(
    "SELECT n.*, u.username FROM notices n LEFT JOIN users u ON u.id = n.posted_by
     WHERE n.course_id IS NULL ORDER BY n.created_at DESC"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Post New Notice</div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save">
          <div class="mb-2"><label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" required></div>
          <div class="mb-2"><label class="form-label">Content</label>
            <textarea name="content" class="form-control" rows="5" required></textarea></div>
          <div class="mb-2"><label class="form-label">Target Audience</label>
            <select name="role_target" class="form-select">
              <option value="all">Everyone</option>
              <option value="student">Students Only</option>
              <option value="teacher">Teachers Only</option>
              <option value="accountant">Accountants Only</option>
              <option value="librarian">Librarians Only</option>
            </select></div>
          <div class="form-check mb-3">
            <input type="checkbox" name="is_important" class="form-check-input" id="imp">
            <label class="form-check-label" for="imp">Mark as important</label>
          </div>
          <button class="btn btn-primary w-100"><i class="fa-solid fa-bullhorn me-1"></i> Post Notice</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">All Notices (<?= count($notices) ?>)</div>
      <div class="card-body">
        <?php foreach ($notices as $n): ?>
          <div class="notice-item <?= $n['is_important'] ? 'important' : '' ?>">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <strong><?= e($n['title']) ?></strong>
                <?php if ($n['is_important']): ?><span class="badge badge-important ms-1">Important</span><?php endif; ?>
                <span class="badge bg-secondary ms-1 text-capitalize"><?= e($n['role_target']) ?></span>
              </div>
              <a href="?delete=<?= (int)$n['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete this notice?"><i class="fa-solid fa-trash"></i></a>
            </div>
            <div class="text-muted small mb-1">By <?= e($n['username'] ?? 'System') ?> on <?= fmt_date($n['created_at'], 'd M Y, H:i') ?></div>
            <div><?= nl2br(e($n['content'])) ?></div>
          </div>
        <?php endforeach; ?>
        <?php if (!$notices): ?><p class="text-muted text-center py-4 mb-0">No notices posted yet.</p><?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
