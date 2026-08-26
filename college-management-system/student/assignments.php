<?php
require_once __DIR__ . '/../config/config.php';
require_role('student');
$base = '..';
$page_title = 'Assignments';

$studentId = $_SESSION['profile_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit') {
    verify_csrf();
    $assignmentId = (int)($_POST['assignment_id'] ?? 0);

    // Verify this assignment belongs to a course the student is enrolled in.
    $check = $pdo->prepare(
        "SELECT a.id FROM assignments a
         JOIN enrollments en ON en.course_id = a.course_id AND en.student_id = ?
         WHERE a.id = ?"
    );
    $check->execute([$studentId, $assignmentId]);
    if (!$check->fetch()) {
        set_flash('error', 'Invalid assignment.');
        redirect('assignments.php');
    }

    if (empty($_FILES['file']['name'])) {
        set_flash('error', 'Please choose a file to submit.');
        redirect('assignments.php');
    }

    $allowedExt = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip', 'txt', 'jpg', 'png'];
    $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        set_flash('error', 'Invalid or failed file upload.');
        redirect('assignments.php');
    }

    $safeName = uniqid('sub_') . '.' . $ext;
    $dest = BASE_PATH . '/uploads/submissions/' . $safeName;
    if (move_uploaded_file($_FILES['file']['tmp_name'], $dest)) {
        $stmt = $pdo->prepare(
            "INSERT INTO submissions (assignment_id, student_id, file_path) VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE file_path = VALUES(file_path), submitted_at = NOW()"
        );
        $stmt->execute([$assignmentId, $studentId, 'uploads/submissions/' . $safeName]);
        set_flash('success', 'Assignment submitted successfully.');
    } else {
        set_flash('error', 'Failed to upload submission.');
    }
    redirect('assignments.php');
}

$assignments = $pdo->prepare(
    "SELECT a.*, c.code, s.file_path AS submission_file, s.submitted_at, s.grade AS submission_grade
     FROM assignments a
     JOIN courses c ON c.id = a.course_id
     JOIN enrollments en ON en.course_id = a.course_id AND en.student_id = ?
     LEFT JOIN submissions s ON s.assignment_id = a.id AND s.student_id = ?
     ORDER BY a.due_date IS NULL, a.due_date ASC"
);
$assignments->execute([$studentId, $studentId]);
$assignments = $assignments->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="card">
  <div class="card-header">My Assignments (<?= count($assignments) ?>)</div>
  <div class="card-body">
    <?php foreach ($assignments as $a): ?>
      <div class="notice-item">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
          <div>
            <strong><?= e($a['title']) ?></strong> <span class="badge bg-secondary"><?= e($a['code']) ?></span>
            <div class="text-muted small">Due: <?= fmt_date($a['due_date']) ?></div>
            <?php if ($a['description']): ?><div class="small mt-1"><?= e($a['description']) ?></div><?php endif; ?>
            <?php if ($a['file_path']): ?><div class="small mt-1"><a href="<?= $base ?>/<?= e($a['file_path']) ?>" target="_blank"><i class="fa-solid fa-paperclip me-1"></i>Assignment file</a></div><?php endif; ?>
          </div>
          <div class="text-end">
            <?php if ($a['submission_file']): ?>
              <span class="badge bg-success mb-1">Submitted</span>
              <?php if ($a['submission_grade']): ?><span class="badge bg-primary mb-1">Grade: <?= e($a['submission_grade']) ?></span><?php endif; ?>
              <div class="small text-muted">on <?= fmt_date($a['submitted_at'], 'd M Y, H:i') ?></div>
            <?php else: ?>
              <form method="post" enctype="multipart/form-data" class="d-flex gap-1">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="submit">
                <input type="hidden" name="assignment_id" value="<?= (int)$a['id'] ?>">
                <input type="file" name="file" class="form-control form-control-sm" required style="max-width:180px;">
                <button class="btn btn-sm btn-primary">Submit</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$assignments): ?><p class="text-muted text-center py-4 mb-0">No assignments yet.</p><?php endif; ?>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
