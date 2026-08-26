<?php
require_once __DIR__ . '/../config/config.php';
require_role('teacher');
$base = '..';
$page_title = 'Assignments';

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
    $description = clean($_POST['description'] ?? '');
    $dueDate = clean($_POST['due_date'] ?? '') ?: null;

    if (!in_array($courseId, $courseIds, true) || $title === '') {
        set_flash('error', 'Please select a valid course and enter a title.');
        redirect('assignments.php');
    }

    $filePath = null;
    if (!empty($_FILES['file']['name'])) {
        $allowedExt = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip', 'txt', 'jpg', 'png'];
        $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowedExt, true) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $safeName = uniqid('assign_') . '.' . $ext;
            $dest = BASE_PATH . '/uploads/assignments/' . $safeName;
            if (move_uploaded_file($_FILES['file']['tmp_name'], $dest)) {
                $filePath = 'uploads/assignments/' . $safeName;
            }
        } else {
            set_flash('error', 'Invalid file type. Allowed: pdf, doc(x), ppt(x), zip, txt, jpg, png.');
        }
    }

    $stmt = $pdo->prepare(
        "INSERT INTO assignments (course_id, teacher_id, title, description, due_date, file_path) VALUES (?,?,?,?,?,?)"
    );
    $stmt->execute([$courseId, $teacherId, $title, $description, $dueDate, $filePath]);
    set_flash('success', 'Assignment posted.');
    redirect('assignments.php');
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM assignments WHERE id = ? AND teacher_id = ?");
    $stmt->execute([$id, $teacherId]);
    set_flash('success', 'Assignment deleted.');
    redirect('assignments.php');
}

$assignments = $pdo->prepare(
    "SELECT a.*, c.code, c.title AS course_title,
      (SELECT COUNT(*) FROM submissions sub WHERE sub.assignment_id = a.id) AS submission_count
     FROM assignments a JOIN courses c ON c.id = a.course_id
     WHERE a.teacher_id = ? ORDER BY a.created_at DESC"
);
$assignments->execute([$teacherId]);
$assignments = $assignments->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Post New Assignment</div>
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
          <div class="mb-2"><label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3"></textarea></div>
          <div class="mb-2"><label class="form-label">Due Date</label>
            <input type="date" name="due_date" class="form-control"></div>
          <div class="mb-3"><label class="form-label">Attachment (optional)</label>
            <input type="file" name="file" class="form-control"></div>
          <button class="btn btn-primary w-100"><i class="fa-solid fa-plus me-1"></i> Post Assignment</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">My Assignments (<?= count($assignments) ?>)</div>
      <div class="card-body table-responsive">
        <table class="table table-hover">
          <thead><tr><th>Title</th><th>Course</th><th>Due Date</th><th>Submissions</th><th>File</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($assignments as $a): ?>
            <tr>
              <td><?= e($a['title']) ?></td>
              <td><span class="badge bg-secondary"><?= e($a['code']) ?></span></td>
              <td><?= fmt_date($a['due_date']) ?></td>
              <td><?= (int)$a['submission_count'] ?></td>
              <td><?php if ($a['file_path']): ?><a href="<?= $base ?>/<?= e($a['file_path']) ?>" target="_blank"><i class="fa-solid fa-paperclip"></i></a><?php else: ?>-<?php endif; ?></td>
              <td><a href="?delete=<?= (int)$a['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete this assignment?"><i class="fa-solid fa-trash"></i></a></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$assignments): ?><tr><td colspan="6" class="text-center text-muted py-4">No assignments posted yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
