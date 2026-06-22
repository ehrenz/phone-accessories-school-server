<?php
require_once 'includes/init.php';

function product_detail_stars($rating) {
    $rating = (int)round((float)$rating);
    $stars = '';

    for ($i = 1; $i <= 5; $i++) {
        $stars .= ($i <= $rating) ? '★' : '☆';
    }

    return $stars;
}

$product_id = $_GET['id'] ?? '';

if ($product_id === '') {
    header('Location: products.php');
    exit;
}

$errors = [];
$product = null;
$reviews = [];
$attributes = [];
$similar_products = [];
$avg_rating = 0;
$review_count = 0;

try {
    // Load product
    $stmt = $pdo->prepare("
        SELECT
            p.product_id,
            p.category_id,
            p.name,
            p.description,
            p.series,
            p.base_price,
            p.status,
            c.name AS category_name,
            COALESCE(i.quantity, 0) AS stock_quantity,
            pi.url AS image_url
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        LEFT JOIN inventory i ON p.product_id = i.product_id
        LEFT JOIN product_images pi
            ON p.product_id = pi.product_id
            AND pi.is_primary = 1
        WHERE p.product_id = :product_id
        AND p.status = 'active'
        LIMIT 1
    ");

    $stmt->execute([':product_id' => $product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        header('Location: products.php');
        exit;
    }

    $product = apply_promo_pricing($pdo, $product);

    // Load rating summary
    $stmt = $pdo->prepare("
        SELECT
            COALESCE(AVG(rating), 0) AS avg_rating,
            COUNT(review_id) AS review_count
        FROM reviews
        WHERE product_id = :product_id
        AND visible = 1
    ");

    $stmt->execute([':product_id' => $product_id]);
    $rating_summary = $stmt->fetch(PDO::FETCH_ASSOC);

    $avg_rating = (float)$rating_summary['avg_rating'];
    $review_count = (int)$rating_summary['review_count'];

    // Load visible reviews
    $stmt = $pdo->prepare("
        SELECT
            r.review_id,
            r.rating,
            r.body,
            r.created_at,
            u.full_name,
            u.email
        FROM reviews r
        INNER JOIN users u ON r.user_id = u.user_id
        WHERE r.product_id = :product_id
        AND r.visible = 1
        ORDER BY r.created_at DESC
    ");

    $stmt->execute([':product_id' => $product_id]);
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Load product attributes
    $stmt = $pdo->prepare("
        SELECT name, value
        FROM product_attributes
        WHERE product_id = :product_id
        ORDER BY name ASC
    ");
    $stmt->execute([':product_id' => $product_id]);
    $attributes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $series = trim((string)($product['series'] ?? ''));
    if ($series !== '') {
        $stmt = $pdo->prepare("
            SELECT
                p.product_id,
                p.category_id,
                p.name,
                p.base_price,
                pi.url AS image_url
            FROM products p
            LEFT JOIN product_images pi
                ON p.product_id = pi.product_id
                AND pi.is_primary = 1
            WHERE p.series = :series
            AND p.category_id = :category_id
            AND p.product_id != :product_id
            AND p.status = 'active'
            ORDER BY p.name ASC
            LIMIT 4
        ");
        $stmt->execute([
            ':series' => $series,
            ':category_id' => $product['category_id'],
            ':product_id' => $product_id
        ]);
        $similar_products = array_map(
            fn($similar_product) => apply_promo_pricing($pdo, $similar_product),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

} catch (PDOException $e) {
    error_log('Product Detail Error: ' . $e->getMessage());
    header('Location: products.php');
    exit;
}

$page_title = $product['name'];
include 'includes/header.php';
?>

<div class="container">

    <p>
        <a href="products.php">&larr; Back to Products</a>
    </p>

    <?php if (isset($_GET['error']) && $_GET['error'] === 'stock'): ?>
        <div class="error">
            Not enough stock available.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['added']) && $_GET['added'] === '1'): ?>
        <div class="success">
            Product added to cart.
        </div>
    <?php endif; ?>

    <div class="product-detail">
        <div class="product-detail-image">
            <?php if (!empty($product['image_url'])): ?>
                <img 
                    src="<?= e($product['image_url']) ?>" 
                    alt="<?= e($product['name']) ?>"
                >
            <?php else: ?>
                <div class="product-detail-image-placeholder">
                    No image
                </div>
            <?php endif; ?>
        </div>

        <div>
            <h1><?= e($product['name']) ?></h1>

            <p>
                <strong>Category:</strong>
                <?= e($product['category_name'] ?? 'No Category') ?>
            </p>

            <h2 class="price">
                <?php if ($product['has_promo']): ?>
                    <del style="color:#888; font-size: 20px; margin-right: 10px;"><?= format_money($product['original_price']) ?></del>
                    <?= format_money($product['promo_price']) ?>
                    <span style="font-size: 14px; color:#dc3545; margin-left: 8px;">
                        <?= e($product['promo_discount_percent']) ?>% off
                    </span>
                <?php else: ?>
                    <?= format_money($product['base_price']) ?>
                <?php endif; ?>
            </h2>

            <div style="margin: 15px 0;">
                <?php if ($review_count > 0): ?>
                    <div class="star-display">
                        <?= product_detail_stars($avg_rating) ?>
                    </div>
                    <p style="margin-top: 5px; color: #555;">
                        Rated <?= number_format($avg_rating, 1) ?> out of 5 
                        based on <?= e($review_count) ?> <?= $review_count === 1 ? 'review' : 'reviews' ?>
                    </p>
                <?php else: ?>
                    <p style="color:#666;">No reviews yet.</p>
                <?php endif; ?>
            </div>

            <p>
                <strong>Stock:</strong>
                <?php if ((int)$product['stock_quantity'] > 0): ?>
                    <span class="stock-ok">
                        <?= e($product['stock_quantity']) ?> available
                    </span>
                <?php else: ?>
                    <span class="stock-low">
                        Out of stock
                    </span>
                <?php endif; ?>
            </p>

            <p><?= nl2br(e($product['description'])) ?></p>

            <?php if (!empty($attributes)): ?>
                <div class="specs-section">
                    <h3>Specifications</h3>
                    <table class="spec-table">
                        <?php foreach ($attributes as $attr): ?>
                            <tr>
                                <td><?= e($attr['name']) ?></td>
                                <td><?= e($attr['value']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php endif; ?>

            <?php if ((int)$product['stock_quantity'] > 0 && !$is_admin): ?>
                <form method="POST" action="cart_action.php" style="margin-top: 20px;">
                    <?php if (isset($_SESSION['csrf_token'])): ?>
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <?php endif; ?>

                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= e($product['product_id']) ?>">

                    <div class="form-row">
                        <label for="quantity"><strong>Quantity</strong></label><br>
                        <input 
                            type="number" 
                            id="quantity"
                            name="quantity" 
                            value="1" 
                            min="1" 
                            max="<?= e($product['stock_quantity']) ?>"
                            style="width: 100px; margin-top: 5px;"
                        >
                    </div>

                    <button type="submit" class="btn">
                        Add to Cart
                    </button>
                </form>
            <?php elseif ((int)$product['stock_quantity'] <= 0): ?>
                <button class="btn btn-disabled" disabled>
                    Out of Stock
                </button>
            <?php else: ?>
                <p class="warning">Admin accounts can browse products but cannot place customer orders.</p>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($similar_products)): ?>
        <section class="same-series-section">
            <div class="same-series-heading">
                <h2>Similar Products</h2>
                <span><?= e($product['series']) ?></span>
            </div>

            <div class="same-series-grid">
                <?php foreach ($similar_products as $similar_product): ?>
                    <article class="same-series-card">
                        <a href="product_detail.php?id=<?= e($similar_product['product_id']) ?>" class="same-series-image">
                            <?php if (!empty($similar_product['image_url'])): ?>
                                <img src="<?= e($similar_product['image_url']) ?>" alt="<?= e($similar_product['name']) ?>">
                            <?php else: ?>
                                <span>No image</span>
                            <?php endif; ?>
                        </a>

                        <div class="same-series-body">
                            <h3>
                                <a href="product_detail.php?id=<?= e($similar_product['product_id']) ?>">
                                    <?= e($similar_product['name']) ?>
                                </a>
                            </h3>

                            <p class="price">
                                <?php if ($similar_product['has_promo']): ?>
                                    <del><?= format_money($similar_product['original_price']) ?></del>
                                    <?= format_money($similar_product['promo_price']) ?>
                                <?php else: ?>
                                    <?= format_money($similar_product['base_price']) ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <hr>

    <h2>Customer Reviews</h2>

    <?php if (empty($reviews)): ?>
        <p style="color:#666;">No customer reviews yet.</p>
    <?php else: ?>
        <?php foreach ($reviews as $review): ?>
            <div class="review-card">
                <div class="star-display">
                    <?= product_detail_stars($review['rating']) ?>
                </div>

                <p>
                    <strong>
                        <?= e($review['full_name'] ?: 'Customer') ?>
                    </strong>

                    <small class="review-meta">
                        <?= e($review['created_at']) ?>
                    </small>
                </p>

                <p><?= nl2br(e($review['body'])) ?></p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const quantityInput = document.getElementById('quantity');

    if (quantityInput) {
        quantityInput.addEventListener('input', function () {
            const max = parseInt(this.max);
            const value = parseInt(this.value);

            if (value > max) {
                alert('Sorry, the quantity cannot exceed available stock.');
                this.value = max;
            }

            if (value < 1) {
                this.value = 1;
            }
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>
