<?php
require_once __DIR__ . '/../config/config.php';
require_role('librarian');
$base = '..';
$page_title = 'Manage Books';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $title = clean($_POST['title'] ?? '');
    $author = clean($_POST['author'] ?? '');
    $isbn = clean($_POST['isbn'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0) ?: null;
    $quantity = max(1, (int)($_POST['quantity'] ?? 1));
    $shelf = clean($_POST['shelf_no'] ?? '');

    if ($title === '') {
        set_flash('error', 'Title is required.');
    } else {
        if ($id > 0) {
            // Preserve currently issued count when updating quantity
            $stmt = $pdo->prepare("SELECT quantity, available FROM books WHERE id=?");
            $stmt->execute([$id]);
            $old = $stmt->fetch();
            $issuedOut = $old['quantity'] - $old['available'];
            $newAvailable = max(0, $quantity - $issuedOut);

            $stmt = $pdo->prepare(
                "UPDATE books SET title=?, author=?, isbn=?, category_id=?, quantity=?, available=?, shelf_no=? WHERE id=?"
            );
            $stmt->execute([$title, $author, $isbn, $categoryId, $quantity, $newAvailable, $shelf, $id]);
            set_flash('success', 'Book updated.');
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO books (title, author, isbn, category_id, quantity, available, shelf_no) VALUES (?,?,?,?,?,?,?)"
            );
            $stmt->execute([$title, $author, $isbn, $categoryId, $quantity, $quantity, $shelf]);
            set_flash('success', 'Book added.');
        }
    }
    redirect('books.php');
}

if (isset($_GET['delete'])) {
    try {
        $pdo->prepare("DELETE FROM books WHERE id=?")->execute([(int)$_GET['delete']]);
        set_flash('success', 'Book deleted.');
    } catch (PDOException $e) {
        set_flash('error', 'Cannot delete: this book has issue history.');
    }
    redirect('books.php');
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM books WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

$categories = $pdo->query("SELECT id, name FROM book_categories ORDER BY name")->fetchAll();
$books = $pdo->query(
    "SELECT b.*, c.name AS cat_name FROM books b LEFT JOIN book_categories c ON c.id = b.category_id ORDER BY b.title"
)->fetchAll();

require BASE_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><?= $editRow ? 'Edit Book' : 'Add New Book' ?></div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
          <div class="mb-2"><label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" required value="<?= e($editRow['title'] ?? '') ?>"></div>
          <div class="mb-2"><label class="form-label">Author</label>
            <input type="text" name="author" class="form-control" value="<?= e($editRow['author'] ?? '') ?>"></div>
          <div class="mb-2"><label class="form-label">ISBN</label>
            <input type="text" name="isbn" class="form-control" value="<?= e($editRow['isbn'] ?? '') ?>"></div>
          <div class="mb-2"><label class="form-label">Category</label>
            <select name="category_id" class="form-select">
              <option value="">—</option>
              <?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (($editRow['category_id'] ?? null) == $c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Quantity</label>
            <input type="number" min="1" name="quantity" class="form-control" value="<?= e($editRow['quantity'] ?? 1) ?>"></div>
          <div class="mb-3"><label class="form-label">Shelf No</label>
            <input type="text" name="shelf_no" class="form-control" value="<?= e($editRow['shelf_no'] ?? '') ?>"></div>
          <button class="btn btn-primary w-100"><i class="fa-solid fa-floppy-disk me-1"></i> <?= $editRow ? 'Update' : 'Save' ?></button>
          <?php if ($editRow): ?><a href="books.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a><?php endif; ?>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>All Books (<?= count($books) ?>)</span>
        <input type="text" class="form-control form-control-sm w-auto" placeholder="Search..." data-table-search="#bookTable">
      </div>
      <div class="card-body table-responsive">
        <table class="table table-hover" id="bookTable">
          <thead><tr><th>Title</th><th>Author</th><th>Category</th><th>Qty</th><th>Available</th><th>Shelf</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($books as $b): ?>
            <tr>
              <td><?= e($b['title']) ?></td>
              <td><?= e($b['author'] ?: '-') ?></td>
              <td><?= e($b['cat_name'] ?? '-') ?></td>
              <td><?= (int)$b['quantity'] ?></td>
              <td><span class="badge <?= $b['available'] > 0 ? 'bg-success' : 'bg-danger' ?>"><?= (int)$b['available'] ?></span></td>
              <td><?= e($b['shelf_no'] ?: '-') ?></td>
              <td>
                <a href="?edit=<?= (int)$b['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                <a href="?delete=<?= (int)$b['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete this book?"><i class="fa-solid fa-trash"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$books): ?><tr><td colspan="7" class="text-center text-muted py-4">No books found.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
