<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
$base = '..';
$page_title = 'Manage Timetable';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    verify_csrf();
    $courseId = (int)($_POST['course_id'] ?? 0);
    $teacherId = (int)($_POST['teacher_id'] ?? 0);
    $roomId = (int)($_POST['classroom_id'] ?? 0) ?: null;
    $day = clean($_POST['day_of_week'] ?? '');
    $start = clean($_POST['start_time'] ?? '');
    $end = clean($_POST['end_time'] ?? '');
    $sessionId = (int)($_POST['session_id'] ?? 0) ?: null;

    if (!$courseId || !$teacherId || !$day || !$start || !$end) {
        set_flash('error', 'All required fields must be filled.');
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO timetable (course_id, teacher_id, classroom_id, day_of_week, start_time, end_time, session_id)
             VALUES (?,?,?,?,?,?,?)"
        );
        $stmt->execute([$courseId, $teacherId, $roomId, $day, $start, $end, $sessionId]);
        set_flash('success', 'Timetable entry added.');
    }
    redirect('timetable.php');
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM timetable WHERE id=?")->execute([(int)$_GET['delete']]);
    set_flash('success', 'Timetable entry removed.');
    redirect('timetable.php');
}

$courses = $pdo->query("SELECT id, code, title FROM courses ORDER BY code")->fetchAll();
$teachers = $pdo->query("SELECT id, name FROM teachers ORDER BY name")->fetchAll();
$rooms = $pdo->query("SELECT id, room_no, building FROM classrooms ORDER BY room_no")->fetchAll();
$sessionsList = $pdo->query("SELECT id, name FROM academic_sessions ORDER BY start_date DESC")->fetchAll();

$entries = $pdo->query(
    "SELECT tt.*, c.code, c.title, t.name AS teacher_name, cr.room_no
     FROM timetable tt
     JOIN courses c ON c.id = tt.course_id
     JOIN teachers t ON t.id = tt.teacher_id
     LEFT JOIN classrooms cr ON cr.id = tt.classroom_id
     ORDER BY FIELD(tt.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), tt.start_time"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Add Timetable Entry</div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save">
          <div class="mb-2"><label class="form-label">Course</label>
            <select name="course_id" class="form-select" required>
              <option value="">Select course</option>
              <?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['code']) ?> - <?= e($c['title']) ?></option><?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Teacher</label>
            <select name="teacher_id" class="form-select" required>
              <option value="">Select teacher</option>
              <?php foreach ($teachers as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Classroom</label>
            <select name="classroom_id" class="form-select">
              <option value="">—</option>
              <?php foreach ($rooms as $r): ?><option value="<?= (int)$r['id'] ?>"><?= e($r['room_no']) ?> <?= $r['building'] ? '('.e($r['building']).')' : '' ?></option><?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Day</label>
            <select name="day_of_week" class="form-select" required>
              <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $d): ?>
                <option value="<?= $d ?>"><?= $d ?></option>
              <?php endforeach; ?>
            </select></div>
          <div class="row g-2 mb-2">
            <div class="col"><label class="form-label">Start Time</label><input type="time" name="start_time" class="form-control" required></div>
            <div class="col"><label class="form-label">End Time</label><input type="time" name="end_time" class="form-control" required></div>
          </div>
          <div class="mb-3"><label class="form-label">Session</label>
            <select name="session_id" class="form-select">
              <option value="">—</option>
              <?php foreach ($sessionsList as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
            </select></div>
          <button class="btn btn-primary w-100"><i class="fa-solid fa-plus me-1"></i> Add Entry</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Weekly Timetable (<?= count($entries) ?> entries)</div>
      <div class="card-body table-responsive">
        <table class="table table-hover">
          <thead><tr><th>Day</th><th>Time</th><th>Course</th><th>Teacher</th><th>Room</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($entries as $t): ?>
            <tr>
              <td><?= e($t['day_of_week']) ?></td>
              <td><?= date('h:i A', strtotime($t['start_time'])) ?> - <?= date('h:i A', strtotime($t['end_time'])) ?></td>
              <td><?= e($t['code']) ?> - <?= e($t['title']) ?></td>
              <td><?= e($t['teacher_name']) ?></td>
              <td><?= e($t['room_no'] ?? '-') ?></td>
              <td><a href="?delete=<?= (int)$t['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Remove this entry?"><i class="fa-solid fa-trash"></i></a></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$entries): ?><tr><td colspan="6" class="text-center text-muted py-4">No timetable entries yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
