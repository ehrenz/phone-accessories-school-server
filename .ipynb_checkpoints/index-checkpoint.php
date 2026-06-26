<?php
#include the initialization file to set up the environment and session
require_once 'includes/init.php';
?>

<?php 
$page_title = 'Phone accessories store';

// Load billboards from database
$billboards = [];
$home_categories = [];
try {
    $stmt = $pdo->query("
        SELECT id, name, title, description, button_text, image_path, link_type, product_id, category_id
        FROM billboards
        WHERE active = 1
        ORDER BY sort_order ASC, id ASC
    ");
    $billboards = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Load Billboards Error: " . $e->getMessage());
}

try {
    $stmt = $pdo->query("
        SELECT category_id, name
        FROM categories
        ORDER BY name ASC
    ");
    $home_categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Load Home Categories Error: " . $e->getMessage());
}

function find_category_id_by_name($categories, $name) {
    foreach ($categories as $category) {
        if (strcasecmp($category['name'], $name) === 0) {
            return $category['category_id'];
        }
    }

    return '';
}

// Helper function to generate billboard link
function get_billboard_link($billboard) {
    if ($billboard['link_type'] === 'product' && !empty($billboard['product_id'])) {
        return '/phone_accessories/product_detail.php?id=' . urlencode($billboard['product_id']);
    } elseif ($billboard['link_type'] === 'category' && !empty($billboard['category_id'])) {
        return '/phone_accessories/products.php?category=' . urlencode($billboard['category_id']);
    }
    return '/phone_accessories/products.php';
}

// Helper function to check if image file exists
function billboard_image_exists($path) {
    $url_path = parse_url($path, PHP_URL_PATH);
    $base_path = '/phone_accessories';

    if (strpos($url_path, $base_path . '/') === 0) {
        $url_path = substr($url_path, strlen($base_path));
    }

    $file_path = __DIR__ . $url_path;
    return file_exists($file_path) && is_readable($file_path);
}

// Add cache-busting parameter to prevent caching
function add_cache_buster($url) {
    $separator = (strpos($url, '?') !== false) ? '&' : '?';
    return $url . $separator . 'v=' . time();
}

include 'includes/header.php';
// open it when finish the header.php file
$audio_category_id = find_category_id_by_name($home_categories, 'Audio Accessories');
$case_category_id = find_category_id_by_name($home_categories, 'Phone Cases');
$charger_category_id = find_category_id_by_name($home_categories, 'Chargers');
?>

<div class="home-page">
    <?php foreach ($billboards as $billboard): 
        if (empty($billboard['image_path']) || !billboard_image_exists($billboard['image_path'])) {
            continue;
        }

        $image = $billboard['image_path'];
        $link = get_billboard_link($billboard);
        $alt_text = $billboard['title'] ?? ucfirst(str_replace('_', ' ', $billboard['name']));
        $image_with_cache = add_cache_buster($image);
        $button_text = trim($billboard['button_text'] ?? '') !== '' ? $billboard['button_text'] : 'Shop Now';
    ?>
    <section class="home-promo home-promo-featured">
        <a href="<?= e($link) ?>">
            <img src="<?= e($image_with_cache) ?>" alt="<?= e($alt_text) ?>">
            <div class="hover-overlay" <?php if ($billboard['description']): ?>style="background: rgba(0,0,0,0.8); flex-direction: column; padding: 40px; text-align: center;"<?php endif; ?>>
                <?php if ($billboard['description']): ?>
                    <?php if ($billboard['title']): ?>
                    <h2 style="color: #fff; font-family: 'Georgia', serif; font-size: 36px; margin-bottom: 20px; line-height: 1.2;"><?= e($billboard['title']) ?></h2>
                    <?php endif; ?>
                    <p style="color: #eee; font-size: 18px; line-height: 1.6; max-width: 600px; margin-bottom: 30px;">
                        <?= nl2br(e($billboard['description'])) ?>
                    </p>
                    <span class="shop-now-text"><?= e($button_text) ?></span>
                <?php else: ?>
                    <span class="shop-now-text"><?= e($button_text) ?></span>
                <?php endif; ?>
            </div>
        </a>
    </section>
    <?php endforeach; ?>
</div>

<!-- Introduction Section -->
<section class="home-intro-section">
    <h2 class="home-intro-title">FIND YOUR ESSENTIALS</h2>
    <p class="home-intro-subtitle">Everything you need to stay connected, protected, and powered throughout the day.</p>
</section>

<!-- Category Showcase Section -->
<section class="category-showcase">
    <div class="category-grid">
        <!-- All Accessories -->
        <div class="category-card category-card-featured">
            <a href="/phone_accessories/products.php">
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
            <a href="/phone_accessories/products.php<?= $audio_category_id !== '' ? '?category=' . e(urlencode($audio_category_id)) : '' ?>">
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
            <a href="/phone_accessories/products.php<?= $case_category_id !== '' ? '?category=' . e(urlencode($case_category_id)) : '' ?>">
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
            <a href="/phone_accessories/products.php<?= $charger_category_id !== '' ? '?category=' . e(urlencode($charger_category_id)) : '' ?>">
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
            <?php foreach ($home_categories as $category): ?>
                <a href="/phone_accessories/products.php?category=<?= e(urlencode($category['category_id'])) ?>" class="category-link">
                    <span class="category-name"><?= e($category['name']) ?></span>
                </a>
            <?php endforeach; ?>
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
                    $product = apply_promo_pricing($pdo, $product);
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
                                <span class="product-price">
                                    <?php if ($product['has_promo']): ?>
                                        <del style="color:#888; font-size: 12px; margin-right: 4px;"><?= format_money($product['original_price']) ?></del>
                                        <?= format_money($product['promo_price']) ?>
                                    <?php else: ?>
                                        <?= format_money($product['base_price']) ?>
                                    <?php endif; ?>
                                </span>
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
