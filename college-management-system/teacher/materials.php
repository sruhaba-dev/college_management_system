<?php
require_once __DIR__ . '/../config/config.php';
require_role('teacher');
$base = '..';
$page_title = 'Study Materials';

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

    if (!in_array($courseId, $courseIds, true) || $title === '' || empty($_FILES['file']['name'])) {
        set_flash('error', 'Please select a course, enter a title, and choose a file.');
        redirect('materials.php');
    }

    $allowedExt = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip', 'txt', 'jpg', 'png', 'mp4'];
    $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        set_flash('error', 'Invalid or failed file upload.');
        redirect('materials.php');
    }

    $safeName = uniqid('mat_') . '.' . $ext;
    $dest = BASE_PATH . '/uploads/materials/' . $safeName;
    if (move_uploaded_file($_FILES['file']['tmp_name'], $dest)) {
        $stmt = $pdo->prepare("INSERT INTO materials (course_id, teacher_id, title, file_path) VALUES (?,?,?,?)");
        $stmt->execute([$courseId, $teacherId, $title, 'uploads/materials/' . $safeName]);
        set_flash('success', 'Material uploaded.');
    } else {
        set_flash('error', 'Failed to upload file.');
    }
    redirect('materials.php');
}

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM materials WHERE id = ? AND teacher_id = ?");
    $stmt->execute([(int)$_GET['delete'], $teacherId]);
    set_flash('success', 'Material removed.');
    redirect('materials.php');
}

$materials = $pdo->prepare(
    "SELECT m.*, c.code FROM materials m JOIN courses c ON c.id = m.course_id
     WHERE m.teacher_id = ? ORDER BY m.uploaded_at DESC"
);
$materials->execute([$teacherId]);
$materials = $materials->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Upload Material</div>
      <div class="card-body">
        <form method="post" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save">
          <div class="mb-2"><label class="form-label">Course</label>
            <select name="course_id" class="form-select" required>
              <option value="">Select course</option>
              <?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['code']) ?> - <?= e($c['title']) ?></option><?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">File</label>
            <input type="file" name="file" class="form-control" required></div>
          <button class="btn btn-primary w-100"><i class="fa-solid fa-upload me-1"></i> Upload</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Uploaded Materials (<?= count($materials) ?>)</div>
      <div class="card-body table-responsive">
        <table class="table table-hover">
          <thead><tr><th>Title</th><th>Course</th><th>Uploaded</th><th>File</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($materials as $m): ?>
            <tr>
              <td><?= e($m['title']) ?></td>
              <td><span class="badge bg-secondary"><?= e($m['code']) ?></span></td>
              <td class="small text-muted"><?= fmt_date($m['uploaded_at'], 'd M Y') ?></td>
              <td><a href="<?= $base ?>/<?= e($m['file_path']) ?>" target="_blank"><i class="fa-solid fa-download"></i></a></td>
              <td><a href="?delete=<?= (int)$m['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete this material?"><i class="fa-solid fa-trash"></i></a></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$materials): ?><tr><td colspan="5" class="text-center text-muted py-4">No materials uploaded yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
