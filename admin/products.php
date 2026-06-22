<?php
require_once 'admin_auth.php';

$category_id = $_GET['category_id'] ?? '';
$status_filter = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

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
            p.base_price,
            p.status,
            c.name AS category_name,
            COALESCE(i.quantity, 0) AS stock_quantity,
            COALESCE(i.low_stock_threshold, 5) AS low_stock_threshold,
            pi.url AS image_url
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        LEFT JOIN inventory i ON p.product_id = i.product_id
        LEFT JOIN product_images pi 
            ON p.product_id = pi.product_id 
            AND pi.is_primary = 1
        WHERE p.status != 'deleted'
    ";

    $params = [];

    if ($category_id !== '') {
        $sql .= " AND p.category_id = :category_id";
        $params[':category_id'] = $category_id;
    }

    if ($status_filter !== '') {
        $sql .= " AND p.status = :status";
        $params[':status'] = $status_filter;
    }

    if ($search !== '') {
        $sql .= " AND p.name LIKE :search";
        $params[':search'] = '%' . $search . '%';
    }

    $sql .= " ORDER BY p.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Admin Products Error: " . $e->getMessage());
    $products = [];
    $categories = [];
}

$page_title = 'Manage Products';
include '../includes/header.php';
?>

<div class="container">
    <h1>Manage Products</h1>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php if (isset($_GET['error']) && $_GET['error'] === 'delete_failed'): ?>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Deletion Failed',
            text: '<?= e($_GET['msg'] ?? 'The database could not delete this record.') ?>',
            confirmButtonColor: '#d33'
        });
    </script>
    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>
    <script>
        Swal.fire({
            icon: 'success',
            title: 'Deleted!',
            text: 'Product has been marked as deleted.',
            timer: 2000,
            showConfirmButton: false
        });
    </script>
    <?php endif; ?>

    <p>
        <a href="add_product.php" class="btn btn-success">
            Add New Product
        </a>
    </p>

    <div class="filter-box">
        <h3>Filter Products</h3>
        <form method="GET" action="products.php" class="filter-form">
            <div>
                <label>Search</label>
                <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search product name">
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
                <label>Status</label>
                <select name="status">
                    <option value="">All Status</option>
                    <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="draft" <?= $status_filter === 'draft' ? 'selected' : '' ?>>Draft</option>
                </select>
            </div>

            <div>
                <button type="submit" class="btn">Filter</button>
                <a href="products.php" class="btn btn-secondary" style="margin-left: 10px;">Reset</a>
            </div>
        </form>
    </div>

    <?php if (empty($products)): ?>
        <p>No products found.</p>
    <?php else: ?>
        <table class="admin-table">
            <tr>
                <th>Image</th>
                <th>Name</th>
                <th>Category</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Low Stock Limit</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>

            <?php foreach ($products as $product): ?>
                <tr>
                    <td>
                        <?php if (!empty($product['image_url'])): ?>
                            <img src="../<?= e($product['image_url']) ?>" width="70" alt="Product Image">
                        <?php else: ?>
                            No image
                        <?php endif; ?>
                    </td>

                    <td><?= e($product['name']) ?></td>
                    <td><?= e($product['category_name'] ?? 'No Category') ?></td>
                    <td><?= format_money($product['base_price']) ?></td>

                    <td>
                        <?php if ($product['stock_quantity'] <= $product['low_stock_threshold']): ?>
                            <span class="stock-low">
                                <?= e($product['stock_quantity']) ?>
                            </span>
                        <?php else: ?>
                            <?= e($product['stock_quantity']) ?>
                        <?php endif; ?>
                    </td>

                    <td><?= e($product['low_stock_threshold']) ?></td>
                    <td><?= e($product['status']) ?></td>

                    <td>
                        <a href="../product_detail.php?id=<?= e($product['product_id']) ?>">View</a>
                        |
                        <a href="edit_product.php?id=<?= e($product['product_id']) ?>">Edit</a>
                        |
                        <form method="POST" action="delete_product.php" style="display:inline;"
                              onsubmit="return confirmDelete(this);">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="product_id" value="<?= e($product['product_id']) ?>">
                            <button type="submit" class="btn btn-danger" style="padding: 4px 8px;">
                                Delete
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<script>
function confirmDelete(form) {
    Swal.fire({
        title: 'Delete Product?',
        text: "This will mark the product as deleted.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#aaa',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            form.submit();
        }
    });
    return false;
}
</script>

<?php include '../includes/footer.php'; ?>
