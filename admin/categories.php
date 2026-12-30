<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$error = '';
$edit_cat = null;

// Handle Add / Update / Delete POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Invalid form request. Please try again.');
        header('Location: categories.php');
        exit;
    }

    // CREATE category
    if (isset($_POST['add_category'])) {
        $name = trim($_POST['category_name'] ?? '');
        $desc = trim($_POST['description'] ?? '');

        if ($name === '') {
            $error = 'Category name is required.';
        } else {
            $check = mysqli_prepare($conn, "SELECT id FROM categories WHERE category_name = ? LIMIT 1");
            mysqli_stmt_bind_param($check, "s", $name);
            mysqli_stmt_execute($check);
            mysqli_stmt_store_result($check);
            $exists = mysqli_stmt_num_rows($check) > 0;
            mysqli_stmt_close($check);

            if ($exists) {
                $error = 'A category with that name already exists.';
            } else {
                $stmt = mysqli_prepare($conn, "INSERT INTO categories (category_name, description) VALUES (?, ?)");
                mysqli_stmt_bind_param($stmt, "ss", $name, $desc);
                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    set_flash('success', 'Category added successfully!');
                    header('Location: categories.php');
                    exit;
                }
                mysqli_stmt_close($stmt);
                $error = 'Could not add category.';
            }
        }
    }

    // UPDATE category
    if (isset($_POST['update_category'])) {
        $cat_id = (int)($_POST['category_id'] ?? 0);
        $name = trim($_POST['category_name'] ?? '');
        $desc = trim($_POST['description'] ?? '');

        if ($cat_id <= 0 || $name === '') {
            $error = 'Please enter a valid category name.';
        } else {
            $check = mysqli_prepare($conn, "SELECT id FROM categories WHERE category_name = ? AND id != ? LIMIT 1");
            mysqli_stmt_bind_param($check, "si", $name, $cat_id);
            mysqli_stmt_execute($check);
            mysqli_stmt_store_result($check);
            $exists = mysqli_stmt_num_rows($check) > 0;
            mysqli_stmt_close($check);

            if ($exists) {
                $error = 'Another category with that name already exists.';
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE categories SET category_name = ?, description = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "ssi", $name, $desc, $cat_id);
                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    set_flash('success', 'Category updated successfully!');
                    header('Location: categories.php');
                    exit;
                }
                mysqli_stmt_close($stmt);
                $error = 'Could not update category.';
            }
        }
        $edit_cat = ['id' => $cat_id, 'category_name' => $name, 'description' => $desc];
    }

    // DELETE category (blocked if products still belong to it)
    if (isset($_POST['delete_category'])) {
        $cat_id = (int)($_POST['category_id'] ?? 0);
        $check = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM products WHERE category_id = ?");
        mysqli_stmt_bind_param($check, "i", $cat_id);
        mysqli_stmt_execute($check);
        $prod_count = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($check))['total'];
        mysqli_stmt_close($check);

        if ($prod_count > 0) {
            set_flash('error', 'Cannot delete this category because ' . $prod_count . ' product(s) still belong to it. Move or delete those products first.');
        } else {
            $stmt = mysqli_prepare($conn, "DELETE FROM categories WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $cat_id);
            if (mysqli_stmt_execute($stmt)) {
                set_flash('success', 'Category deleted successfully.');
            } else {
                set_flash('error', 'Could not delete category.');
            }
            mysqli_stmt_close($stmt);
        }
        header('Location: categories.php');
        exit;
    }
}

// Load category for editing when clicking Edit link
if ($edit_cat === null && isset($_GET['action']) && $_GET['action'] === 'edit') {
    $edit_id = (int)($_GET['id'] ?? 0);
    $stmt = mysqli_prepare($conn, "SELECT id, category_name, description FROM categories WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $edit_cat = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

// Read all categories along with product count
$cat_result = mysqli_query(
    $conn,
    "SELECT c.id, c.category_name, c.description, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id
     ORDER BY c.id ASC"
);

$title = "Categories";
include "includes/header.php";
?>
<?php if ($error !== ''): ?>
  <div class="alert error"><?= e($error) ?></div>
<?php endif; ?>

<form class="card" method="post" action="categories.php">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <?php if ($edit_cat): ?>
    <h3>Edit category</h3>
    <input type="hidden" name="category_id" value="<?= (int)$edit_cat['id'] ?>">
  <?php else: ?>
    <h3>Add category</h3>
  <?php endif; ?>

  <label>Category name
    <input name="category_name" value="<?= e($edit_cat['category_name'] ?? '') ?>" required>
  </label>
  <label>Category description
    <textarea name="description" rows="3"><?= e($edit_cat['description'] ?? '') ?></textarea>
  </label>
  <div class="row">
    <?php if ($edit_cat): ?>
      <button type="submit" class="btn" name="update_category">Update category</button>
      <a class="btn alt" href="categories.php">Cancel</a>
    <?php else: ?>
      <button type="submit" class="btn" name="add_category">Add category</button>
    <?php endif; ?>
  </div>
</form>

<div class="scroll">
  <table>
    <tr>
      <th>ID</th>
      <th>Name</th>
      <th>Description</th>
      <th>Products</th>
      <th>Actions</th>
    </tr>
    <?php while ($c = mysqli_fetch_assoc($cat_result)): ?>
      <tr>
        <td><?= (int)$c['id'] ?></td>
        <td><?= e($c['category_name']) ?></td>
        <td><?= e($c['description']) ?></td>
        <td><?= (int)$c['product_count'] ?></td>
        <td>
          <div class="actions">
            <a href="categories.php?action=edit&id=<?= (int)$c['id'] ?>">Edit</a>
            <form class="inline-form" method="post" action="categories.php" onsubmit="return confirm('Delete this category?');">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="category_id" value="<?= (int)$c['id'] ?>">
              <button type="submit" class="link-btn" name="delete_category">Delete</button>
            </form>
          </div>
        </td>
      </tr>
    <?php endwhile; ?>
  </table>
</div>
<?php include "includes/footer.php"; ?>
