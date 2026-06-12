<?php
#include the initialization file to set up the environment and session
require_once 'includes/init.php';

$featured_products = [];
$error_message = "";

// get 8 random featured products for homepage display
try {
    //get active products only
    $stmt = $pdo->prepare("SELECT * FROM v_product_list WHERE status = 'active' LIMIT 8");
    $stmt->execute();
    $featured_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Homepage Products Fetch Error: " . $e->getMessage());
    $error_message = "Unable to load products at the moment. Please try again later.";
}
?>

<?php 
$page_title = 'Phone accessories store';
include 'includes/header.php';
// open it when finish the header.php file
?>

<div class="container" style="text-align: center;">
    <h1>Welcome to our phone accessories store!</h1>
    <p>We offer a wide range of phone accessories, including cases, chargers, and more. Browse our collection and find the perfect accessory for your phone!</p>

    <?php if (!empty($error_message)): ?>
        <div class="error" style="max-width: 600px; margin: 20px auto;">
            <?= e($error_message) ?>
        </div>
    <?php elseif (empty($featured_products)): ?>
        <div class="warning" style="max-width: 600px; margin: 20px auto;">
            No products featured today. Check back soon!
        </div>
    <?php else: ?>
        <div class="product-grid" style="margin-top: 30px;">
            <?php foreach ($featured_products as $product): ?>
                <div class="product-card">
                    <img src="<?= e($product['primary_image_url']) ?>" alt="<?= e($product['name']) ?>">
                    <h3><?= e($product['name']) ?></h3>
                    <p><?= format_money($product['base_price']) ?></p>
                    <a href="product_detail.php?id=<?= e($product['product_id']) ?>" class="btn">View Details</a>
                </div>
            <?php endforeach; ?>
    
    <?php endif; ?>

</div>

<?php
include 'includes/footer.php';
// open it when finish the footer.php file
?>

