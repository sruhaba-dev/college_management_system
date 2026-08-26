<?php
require_once __DIR__ . '/../config/config.php';
require_role('librarian');
$base = '..';
$page_title = 'Book Categories';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    verify_csrf();
    $name = clean($_POST['name'] ?? '');
    if ($name === '') {
        set_flash('error', 'Category name is required.');
    } else {
        try {
            $pdo->prepare("INSERT INTO book_categories (name) VALUES (?)")->execute([$name]);
            set_flash('success', 'Category added.');
        } catch (PDOException $e) {
            set_flash('error', 'Category already exists.');
        }
    }
    redirect('categories.php');
}

if (isset($_GET['delete'])) {
    try {
        $pdo->prepare("DELETE FROM book_categories WHERE id=?")->execute([(int)$_GET['delete']]);
        set_flash('success', 'Category deleted.');
    } catch (PDOException $e) {
        set_flash('error', 'Cannot delete: category is used by existing books.');
    }
    redirect('categories.php');
}

$categories = $pdo->query(
    "SELECT bc.*, (SELECT COUNT(*) FROM books b WHERE b.category_id = bc.id) AS book_count
     FROM book_categories bc ORDER BY bc.name"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Add Category</div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save">
          <div class="mb-3"><label class="form-label">Category Name</label>
            <input type="text" name="name" class="form-control" required></div>
          <button class="btn btn-primary w-100"><i class="fa-solid fa-plus me-1"></i> Add</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">All Categories (<?= count($categories) ?>)</div>
      <div class="card-body table-responsive">
        <table class="table table-hover">
          <thead><tr><th>Name</th><th>Books</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($categories as $c): ?>
            <tr>
              <td><?= e($c['name']) ?></td>
              <td><?= (int)$c['book_count'] ?></td>
              <td><a href="?delete=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete this category?"><i class="fa-solid fa-trash"></i></a></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$categories): ?><tr><td colspan="3" class="text-center text-muted py-4">No categories found.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
