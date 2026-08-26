<?php
require_once __DIR__ . '/../config/config.php';
require_role('student');
$base = '..';
$page_title = 'My Timetable';

$studentId = $_SESSION['profile_id'];

$entries = $pdo->prepare(
    "SELECT tt.*, c.code, c.title, t.name AS teacher_name, cr.room_no
     FROM timetable tt
     JOIN courses c ON c.id = tt.course_id
     JOIN teachers t ON t.id = tt.teacher_id
     LEFT JOIN classrooms cr ON cr.id = tt.classroom_id
     WHERE tt.course_id IN (SELECT course_id FROM enrollments WHERE student_id = ?)
     ORDER BY FIELD(tt.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), tt.start_time"
);
$entries->execute([$studentId]);
$entries = $entries->fetchAll();

$byDay = [];
foreach ($entries as $e) {
    $byDay[$e['day_of_week']][] = $e;
}

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $day): ?>
    <div class="col-md-6 col-lg-4">
      <div class="card h-100">
        <div class="card-header"><?= $day ?></div>
        <div class="card-body">
          <?php if (empty($byDay[$day])): ?>
            <p class="text-muted small mb-0">No classes.</p>
          <?php else: foreach ($byDay[$day] as $t): ?>
            <div class="notice-item">
              <strong><?= e($t['code']) ?></strong> - <?= e($t['title']) ?>
              <div class="text-muted small"><?= date('h:i A', strtotime($t['start_time'])) ?> - <?= date('h:i A', strtotime($t['end_time'])) ?></div>
              <div class="text-muted small">Room <?= e($t['room_no'] ?? '-') ?> &middot; <?= e($t['teacher_name']) ?></div>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
