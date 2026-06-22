<?php
require_once 'admin_auth.php';

function category_uuidv4() {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function category_make_slug($text) {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    return $text ?: 'category-' . time();
}

$errors = [];
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_SESSION['csrf_token'])) {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $errors[] = 'Security token mismatch. Please refresh and try again.';
        }
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $parent_id = $_POST['parent_id'] ?? '';

        if ($name === '') {
            $errors[] = 'Category name is required.';
        }

        if ($parent_id === '') {
            $parent_id = null;
        }

        if (empty($errors)) {
            try {
                $slug = category_make_slug($name);

                $stmt = $pdo->prepare("
                    SELECT category_id
                    FROM categories
                    WHERE name = :name
                    OR slug = :slug
                    LIMIT 1
                ");
                $stmt->execute([
                    ':name' => $name,
                    ':slug' => $slug
                ]);

                if ($stmt->fetch()) {
                    $errors[] = 'Category name or slug already exists.';
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO categories
                        (category_id, parent_id, name, slug, description)
                        VALUES
                        (:category_id, :parent_id, :name, :slug, :description)
                    ");

                    $stmt->execute([
                        ':category_id' => category_uuidv4(),
                        ':parent_id' => $parent_id,
                        ':name' => $name,
                        ':slug' => $slug,
                        ':description' => null
                    ]);

                    $success_message = 'Category added successfully.';
                }

            } catch (PDOException $e) {
                error_log('Add Category Error: ' . $e->getMessage());
                $errors[] = 'Unable to add category.';
            }
        }
    }

    if ($action === 'edit') {
        $category_id = $_POST['category_id'] ?? '';
        $name = trim($_POST['name'] ?? '');
        $parent_id = $_POST['parent_id'] ?? '';

        if ($category_id === '') {
            $errors[] = 'Invalid category.';
        }

        if ($name === '') {
            $errors[] = 'Category name is required.';
        }

        if ($parent_id === '') {
            $parent_id = null;
        }

        if ($parent_id === $category_id) {
            $errors[] = 'A category cannot be its own parent.';
        }

        if (empty($errors)) {
            try {
                $slug = category_make_slug($name);

                $stmt = $pdo->prepare("
                    SELECT category_id
                    FROM categories
                    WHERE (name = :name OR slug = :slug)
                    AND category_id != :category_id
                    LIMIT 1
                ");
                $stmt->execute([
                    ':name' => $name,
                    ':slug' => $slug,
                    ':category_id' => $category_id
                ]);

                if ($stmt->fetch()) {
                    $errors[] = 'Another category already uses this name or slug.';
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE categories
                        SET parent_id = :parent_id,
                            name = :name,
                            slug = :slug
                        WHERE category_id = :category_id
                    ");

                    $stmt->execute([
                        ':parent_id' => $parent_id,
                        ':name' => $name,
                        ':slug' => $slug,
                        ':category_id' => $category_id
                    ]);

                    $success_message = 'Category updated successfully.';
                }

            } catch (PDOException $e) {
                error_log('Edit Category Error: ' . $e->getMessage());
                $errors[] = 'Unable to update category.';
            }
        }
    }

    if ($action === 'delete') {
        $category_id = $_POST['category_id'] ?? '';

        if ($category_id === '') {
            $errors[] = 'Invalid category.';
        }

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM products
                    WHERE category_id = :category_id
                ");
                $stmt->execute([':category_id' => $category_id]);
                $product_count = (int)$stmt->fetchColumn();

                $stmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM categories
                    WHERE parent_id = :category_id
                ");
                $stmt->execute([':category_id' => $category_id]);
                $child_count = (int)$stmt->fetchColumn();

                if ($product_count > 0) {
                    $errors[] = 'Cannot delete this category because it still contains products.';
                } elseif ($child_count > 0) {
                    $errors[] = 'Cannot delete this category because it has child categories.';
                } else {
                    $stmt = $pdo->prepare("
                        DELETE FROM categories
                        WHERE category_id = :category_id
                    ");
                    $stmt->execute([':category_id' => $category_id]);

                    $success_message = 'Category deleted successfully.';
                }

            } catch (PDOException $e) {
                error_log('Delete Category Error: ' . $e->getMessage());
                $errors[] = 'Unable to delete category.';
            }
        }
    }
}

// Fetch categories
try {
    $stmt = $pdo->query("
        SELECT
            c.category_id,
            c.parent_id,
            c.name,
            c.slug,
            parent.name AS parent_name,
            COUNT(DISTINCT p.product_id) AS product_count,
            COUNT(DISTINCT child.category_id) AS child_count
        FROM categories c
        LEFT JOIN categories parent ON c.parent_id = parent.category_id
        LEFT JOIN products p
            ON c.category_id = p.category_id
            AND p.status = 'active'
        LEFT JOIN categories child ON child.parent_id = c.category_id
        GROUP BY
            c.category_id,
            c.parent_id,
            c.name,
            c.slug,
            parent.name
        ORDER BY
            parent.name ASC,
            c.name ASC
    ");

    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Fetch Categories Error: ' . $e->getMessage());
    $categories = [];
    $errors[] = 'Unable to load categories.';
}

$page_title = 'Category Management';
include '../includes/header.php';
?>

<div class="container">
    <h1>Category Management</h1>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <?php if ($success_message): ?>
    <script>
        Swal.fire({
            icon: 'success',
            title: 'Success',
            text: '<?= e($success_message) ?>',
            timer: 2000,
            showConfirmButton: false
        });
    </script>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Error',
                html: '<ul><?php foreach($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>',
                confirmButtonColor: '#d33'
            });
        </script>
    <?php endif; ?>

    <p style="color:#666;">
        Categories are used to organize products, such as Phone Cases, Chargers, Cables, and Power Banks.
    </p>

    <div class="filter-box">
        <h2>Add Category</h2>

        <form method="POST" action="categories.php" class="filter-form" style="display: block;">
            <?php if (isset($_SESSION['csrf_token'])): ?>
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <?php endif; ?>

            <input type="hidden" name="action" value="add">

            <p>
                <label>Category Name</label><br>
                <input type="text" name="name" required placeholder="Example: Power Banks">
            </p>

            <p>
                <label>Parent Category Optional</label><br>
                <select name="parent_id">
                    <option value="">No parent category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat['category_id']) ?>">
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

            <button type="submit" class="btn btn-success">
                Add Category
            </button>
        </form>
    </div>

    <h2>Category List</h2>

    <?php if (empty($categories)): ?>
        <p>No categories found.</p>
    <?php else: ?>
        <table class="admin-table">
            <tr>
                <th>Name</th>
                <th>Parent</th>
                <th>Slug</th>
                <th>Products</th>
                <th>Child Categories</th>
                <th>Action</th>
            </tr>

            <?php foreach ($categories as $cat): ?>
                <tr>
                    <td><strong><?= e($cat['name']) ?></strong></td>
                    <td><?= e($cat['parent_name'] ?? 'None') ?></td>
                    <td><?= e($cat['slug']) ?></td>
                    <td><?= e($cat['product_count']) ?></td>
                    <td><?= e($cat['child_count']) ?></td>
                    <td>
                        <button 
                            type="button"
                            onclick="toggleCategoryEdit('edit-<?= e($cat['category_id']) ?>')"
                            class="btn" style="background: #ffc107; color: #000;"
                        >
                            Edit
                        </button>

                        <form method="POST" action="categories.php" style="display:inline;" onsubmit="return confirm('Delete this category?');">
                            <?php if (isset($_SESSION['csrf_token'])): ?>
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <?php endif; ?>

                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="category_id" value="<?= e($cat['category_id']) ?>">

                            <button 
                                type="submit"
                                class="btn btn-danger"
                            >
                                Delete
                            </button>
                        </form>

                        <div class="edit-category-box" id="edit-<?= e($cat['category_id']) ?>">
                            <form method="POST" action="categories.php">
                                <?php if (isset($_SESSION['csrf_token'])): ?>
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <?php endif; ?>

                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="category_id" value="<?= e($cat['category_id']) ?>">

                                <p>
                                    <label>Name</label><br>
                                    <input 
                                        type="text" 
                                        name="name" 
                                        value="<?= e($cat['name']) ?>" 
                                        required
                                    >
                                </p>

                                <p>
                                    <label>Parent Category</label><br>
                                    <select name="parent_id">
                                        <option value="">No parent category</option>

                                        <?php foreach ($categories as $parent_option): ?>
                                            <?php if ($parent_option['category_id'] !== $cat['category_id']): ?>
                                                <option 
                                                    value="<?= e($parent_option['category_id']) ?>"
                                                    <?= $cat['parent_id'] === $parent_option['category_id'] ? 'selected' : '' ?>
                                                >
                                                    <?= e($parent_option['name']) ?>
                                                </option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                </p>

                                <button 
                                    type="submit"
                                    class="btn"
                                >
                                    Save Changes
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<script>
function toggleCategoryEdit(id) {
    const box = document.getElementById(id);

    if (!box) {
        return;
    }

    if (box.style.display === 'block') {
        box.style.display = 'none';
    } else {
        box.style.display = 'block';
    }
}

</script>

<?php include '../includes/footer.php'; ?>
