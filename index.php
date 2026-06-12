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

<div class="container" style="padding: 50px 0; text-align: center; font-family: Arial, sans-serif;">
    <h1>Welcome to our phone accessories store!</h1>
    <p>We offer a wide range of phone accessories, including cases, chargers, and more. Browse our collection and find the perfect accessory for your phone!</p>

    <?php if (!empty($error_message)): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 15px; margin: 20px auto; border-radius: 5px; max-width: 600px;">
            <?= e($error_message) ?>
        </div>
    <?php elseif (empty($featured_products)): ?>
        <div style="background: #fff3cd; color: #856404; padding: 15px; margin: 20px auto; border-radius: 5px; max-width: 600px;">
            No products featured today. Check back soon!
        </div>
    <?php else: ?>
        <div class="product-grid" style="display: flex; flex-wrap: wrap; justify-content: center; gap: 20px; margin-top: 30px;">
            <?php foreach ($featured_products as $product): ?>
                <div class="product-card" style="border: 1px solid #ddd; border-radius: 8px; padding: 15px; width: 220px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <img src="<?= e($product['primary_image_url']) ?>" alt="<?= e($product['name']) ?>" style="width: 100%; height: auto; border-radius: 4px;">
                    <h3 style="font-size: 18px; margin: 10px 0;"><?= e($product['name']) ?></h3>
                    <p style="color: #555; font-size: 14px;">$<?= number_format($product['base_price'], 2) ?></p>
                    <a href="product_detail.php?id=<?= e($product['product_id']) ?>" style="display: inline-block; margin-top: 10px; background: #007bff; color: #fff; text-decoration: none; padding: 8px 12px; border-radius: 4px;">View Details</a>
                </div>
            <?php endforeach; ?>
    
    <?php endif; ?>

</div>

<?php
include 'includes/footer.php';
// open it when finish the footer.php file
?>

