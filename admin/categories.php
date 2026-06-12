<?php
require_once '../includes/init.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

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
        $preset_name = trim($_POST['preset_name'] ?? '');
        $custom_name = trim($_POST['custom_name'] ?? '');

        if ($preset_name === 'Other') {
            $name = $custom_name;
        } else {
            $name = $preset_name;
        }

        $parent_id = $_POST['parent_id'] ?? '';
        $description = trim($_POST['description'] ?? '');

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
                    WHERE slug = :slug
                    LIMIT 1
                ");
                $stmt->execute([':slug' => $slug]);

                if ($stmt->fetch()) {
                    $errors[] = 'Category already exists.';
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
                        ':description' => $description === '' ? null : $description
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
        $description = trim($_POST['description'] ?? '');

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
                    WHERE slug = :slug
                    AND category_id != :category_id
                    LIMIT 1
                ");
                $stmt->execute([
                    ':slug' => $slug,
                    ':category_id' => $category_id
                ]);

                if ($stmt->fetch()) {
                    $errors[] = 'Another category already uses this name.';
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE categories
                        SET parent_id = :parent_id,
                            name = :name,
                            slug = :slug,
                            description = :description
                        WHERE category_id = :category_id
                    ");

                    $stmt->execute([
                        ':parent_id' => $parent_id,
                        ':name' => $name,
                        ':slug' => $slug,
                        ':description' => $description === '' ? null : $description,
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
                    $errors[] = 'Cannot delete this category because products are using it.';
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
            c.description,
            parent.name AS parent_name,
            COUNT(DISTINCT p.product_id) AS product_count,
            COUNT(DISTINCT child.category_id) AS child_count
        FROM categories c
        LEFT JOIN categories parent ON c.parent_id = parent.category_id
        LEFT JOIN products p ON c.category_id = p.category_id
        LEFT JOIN categories child ON child.parent_id = c.category_id
        GROUP BY
            c.category_id,
            c.parent_id,
            c.name,
            c.slug,
            c.description,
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

    <p style="color:#666;">
        Categories are used to organize products, such as Phone Cases, Chargers, Cables, and Power Banks.
    </p>

    <p>
        <a href="index.php">&larr; Back to Dashboard</a>
    </p>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($success_message !== ''): ?>
        <div class="success">
            <?= e($success_message) ?>
        </div>
    <?php endif; ?>

    <div class="filter-box">
        <h2>Add Category</h2>

        <form method="POST" action="categories.php" class="filter-form" style="display: block;">
            <?php if (isset($_SESSION['csrf_token'])): ?>
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <?php endif; ?>

            <input type="hidden" name="action" value="add">

            <p>
                <label>Category Name</label><br>
                <select id="preset_name" name="preset_name" onchange="toggleCustomCategory()">
                    <option value="">Select a category</option>
                    <option value="Phone Cases">Phone Cases</option>
                    <option value="Screen Protectors">Screen Protectors</option>
                    <option value="Chargers">Chargers</option>
                    <option value="Cables">Cables</option>
                    <option value="Power Banks">Power Banks</option>
                    <option value="Wireless Chargers">Wireless Chargers</option>
                    <option value="Phone Holders">Phone Holders</option>
                    <option value="Car Accessories">Car Accessories</option>
                    <option value="USB Hubs & Adapters">USB Hubs & Adapters</option>
                    <option value="Audio Accessories">Audio Accessories</option>
                    <option value="Other">Other</option>
                </select>
            </p>

            <p id="custom_category_box" style="display:none;">
                <label>Custom Category Name</label><br>
                <input type="text" id="custom_name" name="custom_name">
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

            <p>
                <label>Description</label><br>
                <textarea name="description" rows="3"></textarea>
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
                <th>Description</th>
                <th>Products</th>
                <th>Child Categories</th>
                <th>Action</th>
            </tr>

            <?php foreach ($categories as $cat): ?>
                <tr>
                    <td><strong><?= e($cat['name']) ?></strong></td>
                    <td><?= e($cat['parent_name'] ?? 'None') ?></td>
                    <td><?= e($cat['slug']) ?></td>
                    <td><?= e($cat['description'] ?? '') ?></td>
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

                                <p>
                                    <label>Description</label><br>
                                    <textarea name="description" rows="3"><?= e($cat['description'] ?? '') ?></textarea>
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

function toggleCustomCategory() {
    const select = document.getElementById('preset_name');
    const box = document.getElementById('custom_category_box');
    const input = document.getElementById('custom_name');

    if (!select || !box || !input) {
        return;
    }

    if (select.value === 'Other') {
        box.style.display = 'block';
        input.required = true;
    } else {
        box.style.display = 'none';
        input.required = false;
        input.value = '';
    }
}
</script>

<?php include '../includes/footer.php'; ?>