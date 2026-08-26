<?php
require_once __DIR__ . '/../config/config.php';
require_role('student');
$base = '..';
$page_title = 'My Profile';

$studentId = $_SESSION['profile_id'];
$stmt = $pdo->prepare(
    "SELECT s.*, u.username, d.name AS dept_name, p.name AS program_name, sem.name AS sem_name
     FROM students s
     JOIN users u ON u.id = s.user_id
     LEFT JOIN departments d ON d.id = s.department_id
     LEFT JOIN programs p ON p.id = s.program_id
     LEFT JOIN semesters sem ON sem.id = s.semester_id
     WHERE s.id = ?"
);
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $phone = clean($_POST['phone'] ?? '');
    $address = clean($_POST['address'] ?? '');
    $guardianPhone = clean($_POST['guardian_phone'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    $pdo->prepare("UPDATE students SET phone=?, address=?, guardian_phone=? WHERE id=?")
        ->execute([$phone, $address, $guardianPhone, $studentId]);

    if ($password !== '') {
        $pdo->prepare("UPDATE users SET password=? WHERE id=?")
            ->execute([password_hash($password, PASSWORD_DEFAULT), current_user_id()]);
    }
    set_flash('success', 'Profile updated successfully.');
    redirect('profile.php');
}

require BASE_PATH . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">Student Profile</div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <div class="row g-2">
            <div class="col-md-6 mb-2"><label class="form-label">Roll No</label><input class="form-control" value="<?= e($student['roll_no']) ?>" disabled></div>
            <div class="col-md-6 mb-2"><label class="form-label">Username</label><input class="form-control" value="<?= e($student['username']) ?>" disabled></div>
          </div>
          <div class="mb-2"><label class="form-label">Full Name</label><input class="form-control" value="<?= e($student['name']) ?>" disabled></div>
          <div class="mb-2"><label class="form-label">Email</label><input class="form-control" value="<?= e($student['email']) ?>" disabled></div>
          <div class="row g-2">
            <div class="col-md-6 mb-2"><label class="form-label">Department</label><input class="form-control" value="<?= e($student['dept_name'] ?? '-') ?>" disabled></div>
            <div class="col-md-6 mb-2"><label class="form-label">Program</label><input class="form-control" value="<?= e($student['program_name'] ?? '-') ?>" disabled></div>
          </div>
          <div class="mb-2"><label class="form-label">Semester</label><input class="form-control" value="<?= e($student['sem_name'] ?? '-') ?>" disabled></div>
          <hr>
          <div class="mb-2"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= e($student['phone']) ?>"></div>
          <div class="mb-2"><label class="form-label">Address</label><input type="text" name="address" class="form-control" value="<?= e($student['address']) ?>"></div>
          <div class="mb-3"><label class="form-label">Guardian Phone</label><input type="text" name="guardian_phone" class="form-control" value="<?= e($student['guardian_phone']) ?>"></div>
          <div class="mb-3"><label class="form-label">New Password <span class="text-muted small">(leave blank to keep current)</span></label>
            <input type="password" name="password" class="form-control" minlength="8"></div>
          <button class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i> Save Changes</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
