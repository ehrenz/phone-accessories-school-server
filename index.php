<?php
#include the initialization file to set up the environment and session
require_once 'includes/init.php';
?>

<?php 
$page_title = 'Phone accessories store';
include 'includes/header.php';
// open it when finish the header.php file
?>

<div class="home-page">
    <section class="home-promo home-promo-featured">
        <a href="/phone_accessories/products.php">
            <img src="/phone_accessories/admin/home/newarrival.png" alt="All New PAS Earphone">
            <div class="hover-overlay">
                <span class="shop-now-text">Shop Now</span>
            </div>
        </a>
    </section>

    <section class="home-promo home-promo-featured">
        <a href="/phone_accessories/products.php">
            <img src="/phone_accessories/admin/home/limitedoffer.png" alt="Limited Offer Rick and Morty Phone Case">
            <div class="hover-overlay">
                <span class="shop-now-text">Shop Now</span>
            </div>
        </a>
    </section>

    <section class="home-promo home-promo-featured">
        <a href="/phone_accessories/products.php?category=77602862-66fb-11f1-927a-d8bbc1247427">
            <img src="/phone_accessories/admin/home/nextsale.png" alt="National Audio Day Sale">
            <div class="hover-overlay" style="background: rgba(0,0,0,0.8); flex-direction: column; padding: 40px; text-align: center;">
                <h2 style="color: #fff; font-family: 'Georgia', serif; font-size: 36px; margin-bottom: 20px; line-height: 1.2;">NATIONAL AUDIO DAY CELEBRATION</h2>
                <p style="color: #eee; font-size: 18px; line-height: 1.6; max-width: 600px; margin-bottom: 30px;">
                    Join us next week (July 11-18) as we celebrate! We're offering a massive <strong style="color: #e74c3c; font-size: 24px;">15% OFF</strong> on all premium headphones, earbuds, and speakers. Upgrade your sound experience with the best deals of the season!
                </p>
                <span class="shop-now-text">PREVIEW DEALS</span>
            </div>
        </a>
    </section>
</div>

<!-- Category Showcase Section -->
<section class="category-showcase">
    <div class="category-grid">
        <!-- All Accessories -->
        <div class="category-card category-card-featured">
            <a href="/phone_accessories/products.php?category=77616608-66fb-11f1-927a-d8bbc1247427">
                <img src="/phone_accessories/admin/home/allacc.png" alt="All Accessories">
                <div class="category-overlay">
                    <h3 class="category-title">All Accessories</h3>
                    <p class="category-slogan">Everything You Need</p>
                    <span class="check-category">Check Categories</span>
                </div>
            </a>
        </div>

        <!-- Audio -->
        <div class="category-card category-card-featured">
            <a href="/phone_accessories/products.php?category=77602862-66fb-11f1-927a-d8bbc1247427">
                <img src="/phone_accessories/admin/home/audio.png" alt="Audio">
                <div class="category-overlay">
                    <h3 class="category-title">Premium Audio</h3>
                    <p class="category-slogan">Crystal Clear Sound</p>
                    <span class="check-category">Check Categories</span>
                </div>
            </a>
        </div>

        <!-- Cases -->
        <div class="category-card category-card-featured">
            <a href="/phone_accessories/products.php?category=7761622f-66fb-11f1-927a-d8bbc1247427">
                <img src="/phone_accessories/admin/home/case.png" alt="Cases">
                <div class="category-overlay">
                    <h3 class="category-title">Phone Cases</h3>
                    <p class="category-slogan">Style & Protection</p>
                    <span class="check-category">Check Categories</span>
                </div>
            </a>
        </div>

        <!-- Chargers -->
        <div class="category-card category-card-featured">
            <a href="/phone_accessories/products.php?category=775a1df9-66fb-11f1-927a-d8bbc1247427">
                <img src="/phone_accessories/admin/home/charger.png" alt="Chargers">
                <div class="category-overlay">
                    <h3 class="category-title">Fast Charging</h3>
                    <p class="category-slogan">Power When You Need It</p>
                    <span class="check-category">Check Categories</span>
                </div>
            </a>
        </div>
    </div>
</section>

<!-- All Categories Section -->
<section class="all-categories-section">
    <div class="all-categories-container">
        <h2 class="all-categories-title">SHOP BY CATEGORIES</h2>
        <div class="categories-list">
            <a href="/phone_accessories/products.php?category=77602862-66fb-11f1-927a-d8bbc1247427" class="category-link">
                <span class="category-name">Audio Accessories</span>
            </a>
            <a href="/phone_accessories/products.php?category=77616608-66fb-11f1-927a-d8bbc1247427" class="category-link">
                <span class="category-name">Cables</span>
            </a>
            <a href="/phone_accessories/products.php?category=77616608-66fb-11f1-927a-d8bbc1247427" class="category-link">
                <span class="category-name">Car Accessories</span>
            </a>
            <a href="/phone_accessories/products.php?category=775a1df9-66fb-11f1-927a-d8bbc1247427" class="category-link">
                <span class="category-name">Chargers</span>
            </a>
            <a href="/phone_accessories/products.php?category=7761622f-66fb-11f1-927a-d8bbc1247427" class="category-link">
                <span class="category-name">Phone Cases</span>
            </a>
            <a href="/phone_accessories/products.php?category=77616608-66fb-11f1-927a-d8bbc1247427" class="category-link">
                <span class="category-name">Phone Holders</span>
            </a>
            <a href="/phone_accessories/products.php?category=77602623-66fb-11f1-927a-d8bbc1247427" class="category-link">
                <span class="category-name">Power Banks</span>
            </a>
            <a href="/phone_accessories/products.php?category=7761622f-66fb-11f1-927a-d8bbc1247427" class="category-link">
                <span class="category-name">Screen Protectors</span>
            </a>
            <a href="/phone_accessories/products.php?category=77616608-66fb-11f1-927a-d8bbc1247427" class="category-link">
                <span class="category-name">USB Hubs & Adapters</span>
            </a>
        </div>
    </div>
</section>

<!-- Popular Rated Products Section -->
<section class="popular-products-section">
    <div class="popular-products-container">
        <h2 class="popular-products-title">POPULAR ITEMS</h2>
        <div class="popular-products-grid">
            <?php
            try {
                $popular_sql = "SELECT product_id, category_id, name, base_price, created_at,
                                      category_name, primary_image_url, average_rating,
                                      total_reviews, stock_quantity
                               FROM v_product_list
                               WHERE status = 'active' AND average_rating > 0
                               ORDER BY average_rating DESC, total_reviews DESC
                               LIMIT 6";
                $popular_stmt = $pdo->query($popular_sql);
                $popular_products = $popular_stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($popular_products as $product):
                    $stock_quantity = (int)$product['stock_quantity'];
            ?>
                    <div class="product-card-home">
                        <div class="product-image-home">
                            <?php if (!empty($product['primary_image_url'])): ?>
                                <img src="<?= e($product['primary_image_url']) ?>" alt="<?= e($product['name']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <span style="color: #adb5bd; font-size: 14px;">No Image</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="product-info-home">
                            <span class="product-category"><?= e($product['category_name'] ?? 'General') ?></span>
                            <h3 class="product-name-home">
                                <a href="/phone_accessories/product_detail.php?id=<?= e($product['product_id']) ?>" style="text-decoration: none; color: inherit;">
                                    <?= e($product['name']) ?>
                                </a>
                            </h3>
                            <div class="product-rating">
                                <?= number_format((float)$product['average_rating'], 1) ?> &#9733;
                                <span class="rating-count">(<?= (int)$product['total_reviews'] ?>)</span>
                            </div>
                            
                            <div class="product-footer-home">
                                <span class="product-price">$<?= number_format((float)$product['base_price'], 2) ?></span>
                                <span class="product-stock">
                                    <?= $stock_quantity > 0 ? $stock_quantity . ' in stock' : 'Out of stock' ?>
                                </span>
                            </div>
                            <a href="/phone_accessories/product_detail.php?id=<?= e($product['product_id']) ?>" class="btn btn-view-details" style="display: block; text-align: center; padding: 8px; font-size: 13px;">
                                View Details
                            </a>
                        </div>
                    </div>
            <?php 
                endforeach;
            } catch (PDOException $e) {
                error_log("Popular Products Fetch Error: " . $e->getMessage());
            }
            ?>
        </div>
    </div>
</section>

<?php
include 'includes/footer.php';
// open it when finish the footer.php file
?>
