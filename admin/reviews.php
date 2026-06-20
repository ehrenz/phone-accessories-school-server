<?php
require_once 'admin_auth.php';

$errors = [];
$success_message = '';

$category_id = $_GET['category_id'] ?? '';
$product_id = $_GET['product_id'] ?? '';
$visible_filter = $_GET['visible'] ?? '';
$rating_filter = $_GET['rating'] ?? '';

// Update review visibility
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_SESSION['csrf_token'])) {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $errors[] = 'Security token mismatch. Please refresh and try again.';
        }
    }

    $review_id = $_POST['review_id'] ?? '';
    $visible = $_POST['visible'] ?? '';

    if ($review_id === '') {
        $errors[] = 'Invalid review.';
    }

    if (!in_array($visible, ['0', '1'], true)) {
        $errors[] = 'Invalid visibility value.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $review_stmt = $pdo->prepare("
                SELECT user_id, visible
                FROM reviews
                WHERE review_id = :review_id
                FOR UPDATE
            ");
            $review_stmt->execute([':review_id' => $review_id]);
            $review = $review_stmt->fetch(PDO::FETCH_ASSOC);

            if (!$review) {
                throw new Exception('Review not found.');
            }

            $stmt = $pdo->prepare("
                UPDATE reviews
                SET visible = :visible,
                    moderated_by = :moderated_by,
                    moderated_at = CURRENT_TIMESTAMP
                WHERE review_id = :review_id
            ");

            $stmt->execute([
                ':visible' => (int)$visible,
                ':moderated_by' => $_SESSION['user_id'],
                ':review_id' => $review_id
            ]);

            if ((int)$review['visible'] === 1 && (int)$visible === 0) {
                $violation_stmt = $pdo->prepare("
                    UPDATE users
                    SET violation_count = COALESCE(violation_count, 0) + 1,
                        updated_by = :updated_by
                    WHERE user_id = :user_id
                ");
                $violation_stmt->execute([
                    ':updated_by' => $_SESSION['user_id'],
                    ':user_id' => $review['user_id']
                ]);
            }

            $pdo->commit();

            $success_message = 'Review updated successfully.';

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Admin Review Update Error: ' . $e->getMessage());
            $errors[] = 'Unable to update review.';
        }
    }
}

// Fetch reviews
try {
    $cat_stmt = $pdo->query("
        SELECT category_id, name
        FROM categories
        ORDER BY name ASC
    ");
    $categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);

    $product_stmt = $pdo->query("
        SELECT product_id, name
        FROM products
        WHERE status != 'deleted'
        ORDER BY name ASC
    ");
    $products = $product_stmt->fetchAll(PDO::FETCH_ASSOC);

    $sql = "
        SELECT
            r.review_id,
            r.rating,
            r.body,
            r.visible,
            r.created_at,
            r.moderated_at,
            u.full_name,
            u.email,
            p.product_id,
            p.name AS product_name,
            c.name AS category_name,
            m.email AS moderator_email
        FROM reviews r
        INNER JOIN users u ON r.user_id = u.user_id
        INNER JOIN products p ON r.product_id = p.product_id
        LEFT JOIN categories c ON p.category_id = c.category_id
        LEFT JOIN users m ON r.moderated_by = m.user_id
        WHERE 1 = 1
    ";

    $params = [];

    if ($category_id !== '') {
        $sql .= " AND p.category_id = :category_id";
        $params[':category_id'] = $category_id;
    }

    if ($product_id !== '') {
        $sql .= " AND p.product_id = :product_id";
        $params[':product_id'] = $product_id;
    }

    if ($visible_filter !== '') {
        $sql .= " AND r.visible = :visible";
        $params[':visible'] = (int)$visible_filter;
    }

    if ($rating_filter !== '') {
        $sql .= " AND r.rating = :rating";
        $params[':rating'] = (int)$rating_filter;
    }

    $sql .= " ORDER BY r.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Admin Reviews Fetch Error: ' . $e->getMessage());
    $reviews = [];
    $categories = [];
    $products = [];
    $errors[] = 'Unable to load reviews.';
}

$page_title = 'Admin Reviews';
include '../includes/header.php';
?>

<div class="container">
    <h1>Review Moderation</h1>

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
        <h3>Filter Reviews</h3>
        <form method="GET" action="reviews.php" class="filter-form">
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
                <label>Product</label>
                <select name="product_id">
                    <option value="">All Products</option>
                    <?php foreach ($products as $prod): ?>
                        <option value="<?= e($prod['product_id']) ?>" <?= $product_id === $prod['product_id'] ? 'selected' : '' ?>>
                            <?= e($prod['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label>Visibility</label>
                <select name="visible">
                    <option value="">All</option>
                    <option value="1" <?= $visible_filter === '1' ? 'selected' : '' ?>>Visible</option>
                    <option value="0" <?= $visible_filter === '0' ? 'selected' : '' ?>>Hidden</option>
                </select>
            </div>

            <div>
                <label>Rating</label>
                <select name="rating">
                    <option value="">All</option>
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <option value="<?= e($i) ?>" <?= $rating_filter === (string)$i ? 'selected' : '' ?>>
                            <?= e($i) ?> Stars
                        </option>
                    <?php endfor; ?>
                </select>
            </div>

            <div>
                <button type="submit" class="btn">Filter</button>
                <a href="reviews.php" class="btn btn-secondary" style="margin-left: 10px;">Reset</a>
            </div>
        </form>
    </div>

    <?php if (empty($reviews)): ?>
        <p>No reviews found.</p>

        <p style="color:#666;">
            This is okay if no customer has written a review yet. You can add sample review data later for demonstration.
        </p>
    <?php else: ?>

        <table class="admin-table">
            <tr>
                <th>Product</th>
                <th>Category</th>
                <th>User</th>
                <th>Rating</th>
                <th>Review</th>
                <th>Status</th>
                <th>Moderation</th>
                <th>Action</th>
            </tr>

            <?php foreach ($reviews as $review): ?>
                <tr>
                    <td><?= e($review['product_name']) ?></td>

                    <td><?= e($review['category_name'] ?? 'No Category') ?></td>

                    <td>
                        <?= e($review['full_name'] ?: 'No name') ?><br>
                        <small><?= e($review['email']) ?></small>
                    </td>

                    <td><?= e($review['rating']) ?>/5</td>

                    <td>
                        <?= nl2br(e($review['body'])) ?><br>
                        <small>Created: <?= e($review['created_at']) ?></small>
                    </td>

                    <td>
                        <?php if ((int)$review['visible'] === 1): ?>
                            <span class="stock-ok">Visible</span>
                        <?php else: ?>
                            <span class="stock-low">Hidden</span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?php if (!empty($review['moderated_at'])): ?>
                            <small>
                                By: <?= e($review['moderator_email'] ?? 'Unknown') ?><br>
                                At: <?= e($review['moderated_at']) ?>
                            </small>
                        <?php else: ?>
                            <small>Not moderated yet</small>
                        <?php endif; ?>
                    </td>

                    <td>
                        <form method="POST" action="reviews.php">
                            <?php if (isset($_SESSION['csrf_token'])): ?>
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <?php endif; ?>

                            <input type="hidden" name="review_id" value="<?= e($review['review_id']) ?>">

                            <?php if ((int)$review['visible'] === 1): ?>
                                <input type="hidden" name="visible" value="0">
                                <button type="submit" class="btn btn-danger">
                                    Hide
                                </button>
                            <?php else: ?>
                                <input type="hidden" name="visible" value="1">
                                <button type="submit" class="btn btn-success">
                                    Show
                                </button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>

    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
