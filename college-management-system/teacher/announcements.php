<?php
require_once __DIR__ . '/../config/config.php';
require_role('teacher');
$base = '..';
$page_title = 'Course Announcements';

$teacherId = $_SESSION['profile_id'];

$courses = $pdo->prepare(
    "SELECT c.id, c.code, c.title FROM teacher_courses tc JOIN courses c ON c.id = tc.course_id
     WHERE tc.teacher_id = ? ORDER BY c.code"
);
$courses->execute([$teacherId]);
$courses = $courses->fetchAll();
$courseIds = array_column($courses, 'id');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    verify_csrf();
    $courseId = (int)($_POST['course_id'] ?? 0);
    $title = clean($_POST['title'] ?? '');
    $content = clean($_POST['content'] ?? '');

    if (!in_array($courseId, $courseIds, true) || $title === '' || $content === '') {
        set_flash('error', 'Please select a valid course and fill all fields.');
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO notices (title, content, posted_by, role_target, course_id, is_important) VALUES (?,?,?,?,?,0)"
        );
        $stmt->execute([$title, $content, current_user_id(), 'student', $courseId]);
        set_flash('success', 'Announcement posted.');
    }
    redirect('announcements.php');
}

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare(
        "DELETE n FROM notices n JOIN teacher_courses tc ON tc.course_id = n.course_id
         WHERE n.id = ? AND tc.teacher_id = ?"
    );
    $stmt->execute([(int)$_GET['delete'], $teacherId]);
    set_flash('success', 'Announcement deleted.');
    redirect('announcements.php');
}

$notices = [];
if ($courseIds) {
    $in = implode(',', array_fill(0, count($courseIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT n.*, c.code FROM notices n JOIN courses c ON c.id = n.course_id
         WHERE n.course_id IN ($in) ORDER BY n.created_at DESC"
    );
    $stmt->execute($courseIds);
    $notices = $stmt->fetchAll();
}

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Post Announcement</div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save">
          <div class="mb-2"><label class="form-label">Course</label>
            <select name="course_id" class="form-select" required>
              <option value="">Select course</option>
              <?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['code']) ?> - <?= e($c['title']) ?></option><?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Content</label>
            <textarea name="content" class="form-control" rows="4" required></textarea></div>
          <button class="btn btn-primary w-100"><i class="fa-solid fa-bullhorn me-1"></i> Post</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Course Announcements (<?= count($notices) ?>)</div>
      <div class="card-body">
        <?php foreach ($notices as $n): ?>
          <div class="notice-item">
            <div class="d-flex justify-content-between align-items-start">
              <strong><?= e($n['title']) ?></strong>
              <a href="?delete=<?= (int)$n['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete this announcement?"><i class="fa-solid fa-trash"></i></a>
            </div>
            <div class="text-muted small mb-1"><?= e($n['code']) ?> &middot; <?= fmt_date($n['created_at'], 'd M Y, H:i') ?></div>
            <div><?= nl2br(e($n['content'])) ?></div>
          </div>
        <?php endforeach; ?>
        <?php if (!$notices): ?><p class="text-muted text-center py-4 mb-0">No announcements posted yet.</p><?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
