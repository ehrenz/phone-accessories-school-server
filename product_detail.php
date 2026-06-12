<?php
/**
 * File: product_detail.php
 * Function: Display one active product.
 */

require_once 'includes/init.php';

$product_id = isset($_GET['id']) && is_string($_GET['id'])
    ? trim($_GET['id'])
    : '';
$product = null;
$attributes = [];
$error_message = '';

if ($product_id === '' || mb_strlen($product_id) > 36) {
    http_response_code(400);
    $error_message = 'A valid product ID is required.';
} else {
    try {
        $stmt = $pdo->prepare(
            "SELECT product_id, category_id, name, description, base_price,
                    category_name,
                    primary_image_url, average_rating, total_reviews,
                    stock_quantity, attributes_list
             FROM v_product_details
             WHERE product_id = :product_id AND status = 'active'
             LIMIT 1"
        );
        $stmt->execute([':product_id' => $product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            http_response_code(404);
            $error_message = 'Product not found.';
        } elseif (!empty($product['attributes_list'])) {
            $attributes = array_filter(
                array_map('trim', explode(' | ', $product['attributes_list']))
            );
        }
    } catch (PDOException $e) {
        error_log('Product Detail Fetch Error: ' . $e->getMessage());
        http_response_code(500);
        $error_message = 'Unable to load this product at this time.';
    }
}

$page_title = $product ? $product['name'] : 'Product Details';
include 'includes/header.php';
?>

<div style="max-width: 900px; margin: 40px auto; padding: 0 20px; font-family: sans-serif;">
    <p><a href="products.php" style="color: #007bff; text-decoration: none;">&larr; Back to products</a></p>

    <?php if ($error_message !== ''): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px;">
            <?= e($error_message) ?>
        </div>
    <?php else: ?>
        <article style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 30px;">
            <div style="min-height: 300px; background: #f8f9fa; display: flex; align-items: center; justify-content: center; overflow: hidden; border-radius: 8px;">
                <?php if (!empty($product['primary_image_url'])): ?>
                    <img src="<?= e($product['primary_image_url']) ?>" alt="<?= e($product['name']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                <?php else: ?>
                    <span style="color: #6c757d;">No Image</span>
                <?php endif; ?>
            </div>

            <div>
                <?php
                $stock_quantity = max(0, (int)$product['stock_quantity']);
                $category_url = 'products.php?' . http_build_query([
                    'category' => $product['category_id'],
                ]);
                ?>
                <p style="margin-bottom: 5px;">
                    <a href="<?= e($category_url) ?>" style="color: #6c757d; text-decoration: none;">
                        <?= e($product['category_name'] ?? 'General') ?>
                    </a>
                </p>
                <h1 style="margin-top: 0;"><?= e($product['name']) ?></h1>
                <p style="font-size: 24px; color: #dc3545; font-weight: bold;">
                    $<?= number_format((float)$product['base_price'], 2) ?>
                </p>
                <p><?= nl2br(e($product['description'] ?: 'No description is available for this product.')) ?></p>
                <p>
                    <?= number_format((float)$product['average_rating'], 1) ?> &#9733;
                    (<?= (int)$product['total_reviews'] ?> reviews)
                </p>
                <p style="color: <?= $stock_quantity > 0 ? '#28a745' : '#dc3545' ?>;">
                    <strong><?= $stock_quantity > 0 ? $stock_quantity . ' in stock' : 'Out of stock' ?></strong>
                </p>

                <?php if ($attributes !== []): ?>
                    <h2 style="font-size: 18px; margin-top: 25px;">Product details</h2>
                    <ul style="padding-left: 20px;">
                        <?php foreach ($attributes as $attribute): ?>
                            <li><?= e($attribute) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </article>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
