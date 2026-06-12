<?php
require_once 'includes/init.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

function review_uuidv4() {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function render_stars($rating) {
    $rating = (int)$rating;
    $stars = '';

    for ($i = 1; $i <= 5; $i++) {
        $stars .= ($i <= $rating) ? '★' : '☆';
    }

    return $stars;
}

$user_id = $_SESSION['user_id'];
$order_id = $_GET['order_id'] ?? ($_POST['order_id'] ?? '');

$errors = [];
$order = null;
$order_items = [];

if ($order_id === '') {
    header('Location: orders.php');
    exit;
}

// Submit or update review
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_SESSION['csrf_token'])) {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $errors[] = 'Security token mismatch. Please refresh and try again.';
        }
    }

    $form_action = $_POST['form_action'] ?? 'create';
    $review_id = $_POST['review_id'] ?? '';
    $order_item_id = $_POST['order_item_id'] ?? '';
    $product_id = $_POST['product_id'] ?? '';
    $rating = $_POST['rating'] ?? '';
    $body = trim($_POST['body'] ?? '');

    if (!in_array($form_action, ['create', 'update'], true)) {
        $errors[] = 'Invalid action.';
    }

    if ($order_item_id === '') {
        $errors[] = 'Invalid order item.';
    }

    if ($product_id === '') {
        $errors[] = 'Invalid product.';
    }

    if ($rating === '' || !ctype_digit((string)$rating) || (int)$rating < 1 || (int)$rating > 5) {
        $errors[] = 'Rating must be between 1 and 5.';
    }

    if ($body === '') {
        $errors[] = 'Review body is required.';
    }

    if ($form_action === 'update' && $review_id === '') {
        $errors[] = 'Invalid review.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Check order belongs to user and is completed
            $stmt = $pdo->prepare("
                SELECT order_id
                FROM orders
                WHERE order_id = :order_id
                AND user_id = :user_id
                AND status = 'completed'
                LIMIT 1
            ");
            $stmt->execute([
                ':order_id' => $order_id,
                ':user_id' => $user_id
            ]);

            $valid_order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$valid_order) {
                throw new Exception('You can only review completed orders.');
            }

            // Check order item belongs to this order
            $stmt = $pdo->prepare("
                SELECT order_item_id, product_id
                FROM order_items
                WHERE order_item_id = :order_item_id
                AND order_id = :order_id
                AND product_id = :product_id
                LIMIT 1
            ");
            $stmt->execute([
                ':order_item_id' => $order_item_id,
                ':order_id' => $order_id,
                ':product_id' => $product_id
            ]);

            $valid_item = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$valid_item) {
                throw new Exception('Invalid product for this order.');
            }

            if ($form_action === 'create') {
                // Prevent duplicate review for same order item
                $stmt = $pdo->prepare("
                    SELECT review_id
                    FROM reviews
                    WHERE user_id = :user_id
                    AND order_item_id = :order_item_id
                    LIMIT 1
                ");
                $stmt->execute([
                    ':user_id' => $user_id,
                    ':order_item_id' => $order_item_id
                ]);

                $existing_review = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($existing_review) {
                    throw new Exception('You already reviewed this product from this order.');
                }

                // Insert review
                $stmt = $pdo->prepare("
                    INSERT INTO reviews
                    (
                        review_id,
                        user_id,
                        product_id,
                        order_id,
                        order_item_id,
                        rating,
                        body,
                        visible,
                        created_at,
                        moderated_by,
                        moderated_at
                    )
                    VALUES
                    (
                        :review_id,
                        :user_id,
                        :product_id,
                        :order_id,
                        :order_item_id,
                        :rating,
                        :body,
                        1,
                        CURRENT_TIMESTAMP,
                        NULL,
                        NULL
                    )
                ");

                $stmt->execute([
                    ':review_id' => review_uuidv4(),
                    ':user_id' => $user_id,
                    ':product_id' => $product_id,
                    ':order_id' => $order_id,
                    ':order_item_id' => $order_item_id,
                    ':rating' => (int)$rating,
                    ':body' => $body
                ]);
            }

            if ($form_action === 'update') {
                // Update only this user's own review from this order item
                $stmt = $pdo->prepare("
                    UPDATE reviews
                    SET rating = :rating,
                        body = :body
                    WHERE review_id = :review_id
                    AND user_id = :user_id
                    AND order_id = :order_id
                    AND order_item_id = :order_item_id
                    AND product_id = :product_id
                ");

                $stmt->execute([
                    ':rating' => (int)$rating,
                    ':body' => $body,
                    ':review_id' => $review_id,
                    ':user_id' => $user_id,
                    ':order_id' => $order_id,
                    ':order_item_id' => $order_item_id,
                    ':product_id' => $product_id
                ]);

                if ($stmt->rowCount() === 0) {
                    throw new Exception('Review could not be updated.');
                }
            }

            $pdo->commit();

            header('Location: write_review.php?order_id=' . urlencode($order_id) . '&success=1');
            exit;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Write Review Error: ' . $e->getMessage());
            $errors[] = $e->getMessage();
        }
    }
}

// Load order and items
try {
    $stmt = $pdo->prepare("
        SELECT 
            order_id,
            status,
            placed_at,
            total
        FROM orders
        WHERE order_id = :order_id
        AND user_id = :user_id
        LIMIT 1
    ");
    $stmt->execute([
        ':order_id' => $order_id,
        ':user_id' => $user_id
    ]);

    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        header('Location: orders.php');
        exit;
    }

    if ($order['status'] !== 'completed') {
        header('Location: orders.php?error=' . urlencode('You can only review completed orders.'));
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT
            oi.order_item_id,
            oi.product_id,
            oi.quantity,
            oi.unit_price,
            p.name,
            pi.url AS image_url,
            r.review_id,
            r.rating AS existing_rating,
            r.body AS existing_body,
            r.visible
        FROM order_items oi
        INNER JOIN products p ON oi.product_id = p.product_id
        LEFT JOIN product_images pi
            ON p.product_id = pi.product_id
            AND pi.is_primary = 1
        LEFT JOIN reviews r
            ON r.order_item_id = oi.order_item_id
            AND r.user_id = :user_id
        WHERE oi.order_id = :order_id
        ORDER BY p.name ASC
    ");

    $stmt->execute([
        ':order_id' => $order_id,
        ':user_id' => $user_id
    ]);

    $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Write Review Load Error: ' . $e->getMessage());
    header('Location: orders.php?error=' . urlencode('Unable to load review page.'));
    exit;
}

$page_title = 'Write Review';
include 'includes/header.php';
?>

<div class="container" style="max-width: 900px;">
    <h1>Write Review</h1>

    <p>
        <a href="orders.php">&larr; Back to My Orders</a>
    </p>

    <div style="border:1px solid #ddd; padding:15px; border-radius:6px; margin-bottom:25px;">
        <p><strong>Order ID:</strong> <?= e($order['order_id']) ?></p>
        <p><strong>Status:</strong> <?= e($order['status']) ?></p>
        <p><strong>Placed At:</strong> <?= e($order['placed_at']) ?></p>
        <p><strong>Total:</strong> <?= format_money($order['total']) ?></p>
    </div>

    <?php if (isset($_GET['success']) && $_GET['success'] === '1'): ?>
        <div class="success">
            Review saved successfully.
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php foreach ($order_items as $item): ?>
        <div style="border:1px solid #ddd; padding:15px; border-radius:6px; margin-bottom:20px;">
            <div style="display:flex; gap:15px; align-items:flex-start;">
                <div>
                    <?php if (!empty($item['image_url'])): ?>
                        <img src="<?= e($item['image_url']) ?>" width="90" alt="Product Image">
                    <?php else: ?>
                        <div style="width:90px; height:90px; background:#eee; display:flex; align-items:center; justify-content:center;">
                            No image
                        </div>
                    <?php endif; ?>
                </div>

                <div style="flex:1;">
                    <h2 style="margin-top:0;"><?= e($item['name']) ?></h2>

                    <p>
                        Quantity: <?= e($item['quantity']) ?> |
                        Unit Price: <?= format_money($item['unit_price']) ?>
                    </p>

                    <?php if (!empty($item['review_id'])): ?>
                        <div style="background:#f8f9fa; padding:10px; border-radius:4px;">
                            <strong>Your Review:</strong><br>

                            <div class="star-display">
                                <?= render_stars($item['existing_rating']) ?>
                            </div>

                            <p><?= nl2br(e($item['existing_body'])) ?></p>

                            <?php if ((int)$item['visible'] === 0): ?>
                                <small style="color:#dc3545;">This review is hidden by admin.</small>
                            <?php endif; ?>

                            <br><br>

                            <button 
                                type="button"
                                onclick="toggleEditReview('edit-<?= e($item['review_id']) ?>')"
                                class="btn" style="background: #ffc107; color: #000;"
                            >
                                Edit Review
                            </button>
                        </div>

                        <div class="edit-review-box" id="edit-<?= e($item['review_id']) ?>">
                            <form method="POST" action="write_review.php">
                                <?php if (isset($_SESSION['csrf_token'])): ?>
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <?php endif; ?>

                                <input type="hidden" name="form_action" value="update">
                                <input type="hidden" name="order_id" value="<?= e($order_id) ?>">
                                <input type="hidden" name="review_id" value="<?= e($item['review_id']) ?>">
                                <input type="hidden" name="order_item_id" value="<?= e($item['order_item_id']) ?>">
                                <input type="hidden" name="product_id" value="<?= e($item['product_id']) ?>">

                                <p>
                                    <label><strong>Edit Rating</strong></label><br>

                                    <span class="star-rating">
                                        <?php for ($star = 5; $star >= 1; $star--): ?>
                                            <input 
                                                type="radio" 
                                                id="edit-star<?= $star ?>-<?= e($item['review_id']) ?>" 
                                                name="rating" 
                                                value="<?= $star ?>" 
                                                <?= (int)$item['existing_rating'] === $star ? 'checked' : '' ?>
                                                required
                                            >
                                            <label for="edit-star<?= $star ?>-<?= e($item['review_id']) ?>">★</label>
                                        <?php endfor; ?>
                                    </span>
                                </p>

                                <p>
                                    <label><strong>Edit Review</strong></label><br>
                                    <textarea 
                                        name="body" 
                                        rows="4" 
                                        required
                                    ><?= e($item['existing_body']) ?></textarea>
                                </p>

                                <button 
                                    type="submit"
                                    class="btn"
                                >
                                    Save Changes
                                </button>
                            </form>
                        </div>

                    <?php else: ?>
                        <form method="POST" action="write_review.php">
                            <?php if (isset($_SESSION['csrf_token'])): ?>
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <?php endif; ?>

                            <input type="hidden" name="form_action" value="create">
                            <input type="hidden" name="order_id" value="<?= e($order_id) ?>">
                            <input type="hidden" name="order_item_id" value="<?= e($item['order_item_id']) ?>">
                            <input type="hidden" name="product_id" value="<?= e($item['product_id']) ?>">

                            <p>
                                <label><strong>Rating</strong></label><br>

                                <span class="star-rating">
                                    <input type="radio" id="star5-<?= e($item['order_item_id']) ?>" name="rating" value="5" required>
                                    <label for="star5-<?= e($item['order_item_id']) ?>">★</label>

                                    <input type="radio" id="star4-<?= e($item['order_item_id']) ?>" name="rating" value="4">
                                    <label for="star4-<?= e($item['order_item_id']) ?>">★</label>

                                    <input type="radio" id="star3-<?= e($item['order_item_id']) ?>" name="rating" value="3">
                                    <label for="star3-<?= e($item['order_item_id']) ?>">★</label>

                                    <input type="radio" id="star2-<?= e($item['order_item_id']) ?>" name="rating" value="2">
                                    <label for="star2-<?= e($item['order_item_id']) ?>">★</label>

                                    <input type="radio" id="star1-<?= e($item['order_item_id']) ?>" name="rating" value="1">
                                    <label for="star1-<?= e($item['order_item_id']) ?>">★</label>
                                </span>
                            </p>

                            <p>
                                <label><strong>Review</strong></label><br>
                                <textarea 
                                    name="body" 
                                    rows="4" 
                                    required
                                    placeholder="Write your review here..."
                                ></textarea>
                            </p>

                            <button 
                                type="submit"
                                class="btn"
                            >
                                Submit Review
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script>
function toggleEditReview(id) {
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

<?php include 'includes/footer.php'; ?>