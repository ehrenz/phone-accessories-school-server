<?php
require_once '../includes/init.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$errors = [];
$success_message = '';

$category_id = $_GET['category_id'] ?? '';
$stock_filter = $_GET['stock_filter'] ?? '';
$search = trim($_GET['search'] ?? '');

// Update inventory quantity / threshold
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_SESSION['csrf_token'])) {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $errors[] = 'Security token mismatch. Please refresh and try again.';
        }
    }

    $product_id = $_POST['product_id'] ?? '';
    $quantity = $_POST['quantity'] ?? '';
    $low_stock_threshold = $_POST['low_stock_threshold'] ?? '';

    if ($product_id === '') {
        $errors[] = 'Invalid product.';
    }

    if ($quantity === '' || !ctype_digit((string)$quantity)) {
        $errors[] = 'Quantity must be a valid number.';
    }

    if ($low_stock_threshold === '' || !ctype_digit((string)$low_stock_threshold)) {
        $errors[] = 'Low stock threshold must be a valid number.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE inventory
                SET quantity = :quantity,
                    low_stock_threshold = :low_stock_threshold,
                    updated_at = CURRENT_TIMESTAMP
                WHERE product_id = :product_id
            ");

            $stmt->execute([
                ':quantity' => (int)$quantity,
                ':low_stock_threshold' => (int)$low_stock_threshold,
                ':product_id' => $product_id
            ]);

            $success_message = 'Inventory updated successfully.';

        } catch (PDOException $e) {
            error_log('Admin Inventory Update Error: ' . $e->getMessage());
            $errors[] = 'Unable to update inventory.';
        }
    }
}

// Fetch all inventory
try {
    $cat_stmt = $pdo->query("
        SELECT category_id, name
        FROM categories
        ORDER BY name ASC
    ");
    $categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);

    $sql = "
        SELECT
            p.product_id,
            p.name,
            p.status,
            c.name AS category_name,
            i.quantity,
            i.low_stock_threshold,
            i.updated_at
        FROM inventory i
        INNER JOIN products p ON i.product_id = p.product_id
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.status != 'deleted'
    ";

    $params = [];

    if ($category_id !== '') {
        $sql .= " AND p.category_id = :category_id";
        $params[':category_id'] = $category_id;
    }

    if ($search !== '') {
        $sql .= " AND p.name LIKE :search";
        $params[':search'] = '%' . $search . '%';
    }

    if ($stock_filter === 'low') {
        $sql .= " AND i.quantity <= i.low_stock_threshold";
    }

    $sql .= " ORDER BY 
        CASE 
            WHEN i.quantity <= i.low_stock_threshold THEN 0
            ELSE 1
        END,
        i.quantity ASC,
        p.name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Admin Inventory Fetch Error: ' . $e->getMessage());
    $items = [];
    $categories = [];
    $errors[] = 'Unable to load inventory.';
}

$page_title = 'Admin Inventory';
include '../includes/header.php';
?>

<div class="container">
    <h1>Inventory Management</h1>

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
        <h3>Filter Inventory</h3>
        <form method="GET" action="inventory.php" class="filter-form">
            <div>
                <label>Search</label>
                <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search product">
            </div>

            <div>
                <label>Category</label>
                <select name="category_id">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat['category_id']) ?>" <?= $category_id === $cat['category_id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label>Stock</label>
                <select name="stock_filter">
                    <option value="">All Stock</option>
                    <option value="low" <?= $stock_filter === 'low' ? 'selected' : '' ?>>Low Stock Only</option>
                </select>
            </div>

            <div>
                <button type="submit" class="btn">Filter</button>
                <a href="inventory.php" class="btn btn-secondary" style="margin-left: 10px;">Reset</a>
            </div>
        </form>
    </div>

    <?php if (empty($items)): ?>
        <p>No inventory records found.</p>
    <?php else: ?>
        <table class="admin-table">
            <tr>
                <th>Product</th>
                <th>Category</th>
                <th>Status</th>
                <th>Quantity</th>
                <th>Low Stock Threshold</th>
                <th>Warning</th>
                <th>Updated At</th>
                <th>Action</th>
            </tr>

            <?php foreach ($items as $item): ?>
                <?php $is_low_stock = (int)$item['quantity'] <= (int)$item['low_stock_threshold']; ?>

                <tr style="<?= $is_low_stock ? 'background:#fff3cd;' : '' ?>">
                    <td>
                        <strong><?= e($item['name']) ?></strong><br>
                        <small><?= e($item['product_id']) ?></small>
                    </td>

                    <td><?= e($item['category_name'] ?? 'No Category') ?></td>

                    <td><?= e($item['status']) ?></td>

                    <td>
                        <?php if ($is_low_stock): ?>
                            <strong class="stock-low"><?= e($item['quantity']) ?></strong>
                        <?php else: ?>
                            <?= e($item['quantity']) ?>
                        <?php endif; ?>
                    </td>

                    <td><?= e($item['low_stock_threshold']) ?></td>

                    <td>
                        <?php if ($is_low_stock): ?>
                            <span class="stock-low">Low Stock</span>
                        <?php else: ?>
                            <span class="stock-ok">OK</span>
                        <?php endif; ?>
                    </td>

                    <td><?= e($item['updated_at']) ?></td>

                    <td>
                        <form method="POST" action="inventory.php">
                            <?php if (isset($_SESSION['csrf_token'])): ?>
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <?php endif; ?>

                            <input type="hidden" name="product_id" value="<?= e($item['product_id']) ?>">

                            <label>Quantity</label><br>
                            <input 
                                type="number" 
                                name="quantity" 
                                value="<?= e($item['quantity']) ?>" 
                                min="0"
                                style="width: 80px; margin-bottom: 5px;"
                            >

                            <br>

                            <label>Threshold</label><br>
                            <input 
                                type="number" 
                                name="low_stock_threshold" 
                                value="<?= e($item['low_stock_threshold']) ?>" 
                                min="0"
                                style="width: 80px; margin-bottom: 8px;"
                            >

                            <br>

                            <button type="submit" class="btn">
                                Update
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>