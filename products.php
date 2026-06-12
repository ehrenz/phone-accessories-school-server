<?php
/**
 * File: products.php
 * Function: Display the catalog with dynamic search and category filtering.
 */

// 1. Core initialization
require_once 'includes/init.php';

// Accept only scalar parameters so values such as ?search[]=x cannot cause
// trim() to throw a TypeError.
$search_query = isset($_GET['search']) && is_string($_GET['search'])
    ? trim($_GET['search'])
    : '';
$category_id = isset($_GET['category']) && is_string($_GET['category'])
    ? trim($_GET['category'])
    : '';
$sort = isset($_GET['sort']) && is_string($_GET['sort'])
    ? trim($_GET['sort'])
    : 'newest';

$search_query = mb_substr($search_query, 0, 255);
if (mb_strlen($category_id) > 36) {
    $category_id = '';
}

$products = [];
$categories = [];
$error_message = '';
$category_error = '';

// 2. Fetch categories for the sidebar filter
try {
    $cat_stmt = $pdo->query("SELECT category_id, name FROM categories ORDER BY name ASC");
    $categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Categories Fetch Error: " . $e->getMessage());
    $category_error = 'Categories are temporarily unavailable.';
}

// 3. Build the dynamic SQL query for products
try {
    $sql = "SELECT product_id, category_id, name, base_price, created_at,
                   category_name, primary_image_url, average_rating,
                   total_reviews, stock_quantity
            FROM v_product_list
            WHERE status = 'active'";
    $params = [];

    // Append search condition if the user entered a keyword
    if ($search_query !== '') {
        $sql .= " AND name LIKE :search ESCAPE '='";
        $escaped_search = str_replace(
            ['=', '%', '_'],
            ['==', '=%', '=_'],
            $search_query
        );
        $params[':search'] = '%' . $escaped_search . '%';
    }

    // Append category condition if the user selected a specific category
    if ($category_id !== '') {
        $sql .= " AND category_id = :category_id";
        $params[':category_id'] = $category_id;
    }

    // Apply sorting logic
    if ($sort === 'price_low') {
        $sql .= " ORDER BY base_price ASC";
    } elseif ($sort === 'price_high') {
        $sql .= " ORDER BY base_price DESC";
    } elseif ($sort === 'name') {
        $sql .= " ORDER BY name ASC";
    } else {
        $sql .= " ORDER BY created_at DESC";
    }

    // Prepare and execute the dynamic statement securely
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Products Fetch Error: " . $e->getMessage());
    $error_message = "Unable to load products at this time. Please try again later.";
}

// 4. Render Layout
$page_title = "Shop Products";
include 'includes/header.php';

$all_products_url = 'products.php';
if ($search_query !== '') {
    $all_products_url .= '?' . http_build_query(['search' => $search_query]);
}
?>

<div class="container" style="display: flex; gap: 30px;">
    
    <aside style="width: 250px; flex-shrink: 0;">
        <div class="card" style="background: #f8f9fa;">
            
            <h3 style="margin-top: 0; font-size: 18px; border-bottom: 2px solid #007bff; padding-bottom: 10px;">Search</h3>
            
            <form action="products.php" method="GET" style="margin-bottom: 20px;">
                <?php if ($category_id !== ''): ?>
                    <input type="hidden" name="category" value="<?= e($category_id) ?>">
                <?php endif; ?>
                
                <input type="text" name="search" placeholder="Keyword..." value="<?= e($search_query) ?>" style="margin-bottom: 10px;">
                <button type="submit" class="btn" style="width: 100%; padding: 8px;">Search</button>
            </form>

            <h3 style="margin-top: 30px; font-size: 18px; border-bottom: 2px solid #007bff; padding-bottom: 10px;">Categories</h3>
            
            <ul style="list-style: none; padding: 0; margin: 0;">
                <li style="margin-bottom: 8px;">
                    <a href="<?= e($all_products_url) ?>"
                       style="text-decoration: none; color: <?= $category_id === '' ? '#007bff' : '#333' ?>; font-weight: <?= $category_id === '' ? 'bold' : 'normal' ?>;">
                       All Products
                    </a>
                </li>
                
                <?php foreach ($categories as $cat): ?>
                    <li style="margin-bottom: 8px;">
                        <?php 
                        $cat_query = ['category' => $cat['category_id']];
                        if ($search_query !== '') {
                            $cat_query['search'] = $search_query;
                        }
                        $cat_url = 'products.php?' . http_build_query($cat_query);
                        ?>
                        <a href="<?= e($cat_url) ?>"
                           style="text-decoration: none; color: <?= $category_id === $cat['category_id'] ? '#007bff' : '#333' ?>; font-weight: <?= $category_id === $cat['category_id'] ? 'bold' : 'normal' ?>;">
                           <?= e($cat['name']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php if ($category_error !== ''): ?>
                <p style="margin: 12px 0 0; color: #721c24; font-size: 13px;">
                    <?= e($category_error) ?>
                </p>
            <?php endif; ?>
            
        </div>
    </aside>

    <section style="flex-grow: 1;">
        <h2 style="margin-top: 0; border-bottom: 2px solid #eee; padding-bottom: 10px;">
            Our Products 
            <?php if ($search_query !== ''): ?>
                <span style="font-size: 16px; color: #666; font-weight: normal;">(Results for "<?= e($search_query) ?>")</span>
            <?php endif; ?>
        </h2>

        <div class="filter-box">
            <h3 style="margin-top: 0; margin-bottom: 15px;">Filter & Sort</h3>
            <form method="GET" action="products.php" class="filter-form">
                <div>
                    <label>Search</label>
                    <input type="text" name="search" value="<?= e($search_query) ?>" placeholder="Search products">
                </div>

                <div>
                    <label>Category</label>
                    <select name="category">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat['category_id']) ?>" <?= $category_id === $cat['category_id'] ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label>Sort</label>
                    <select name="sort">
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                        <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price Low to High</option>
                        <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price High to Low</option>
                        <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name A-Z</option>
                    </select>
                </div>

                <div>
                    <button type="submit" class="btn">Filter</button>
                    <a href="products.php" class="btn btn-secondary" style="margin-left: 10px;">Reset</a>
                </div>
            </form>
        </div>

        <?php if (!empty($error_message)): ?>
            <div class="error">
                <?= e($error_message) ?>
            </div>
            
        <?php elseif (empty($products)): ?>
            <div style="padding: 40px; text-align: center; background: #f8f9fa; border-radius: 8px; color: #6c757d;">
                <p style="font-size: 18px; margin-bottom: 10px;">No products found matching your criteria.</p>
                <a href="products.php" style="color: #007bff; text-decoration: none;">Clear filters and view all products</a>
            </div>
            
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        
                        <div style="height: 180px; background: #f8f9fa; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                            <?php if (!empty($product['primary_image_url'])): ?>
                                <img src="<?= e($product['primary_image_url']) ?>" alt="<?= e($product['name']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <span style="color: #adb5bd; font-size: 14px;">No Image</span>
                            <?php endif; ?>
                        </div>
                        
                        <div style="padding: 15px; flex-grow: 1; display: flex; flex-direction: column; justify-content: space-between;">
                            <div>
                                <span style="font-size: 11px; color: #6c757d; text-transform: uppercase; font-weight: bold;"><?= e($product['category_name'] ?? 'General') ?></span>
                                <h3 style="margin: 5px 0 10px 0; font-size: 15px; color: #212529; line-height: 1.4;">
                                    <a href="product_detail.php?id=<?= e($product['product_id']) ?>" style="text-decoration: none; color: inherit;">
                                        <?= e($product['name']) ?>
                                    </a>
                                </h3>
                                <div style="margin-bottom: 10px; font-size: 12px; color: #ffc107;">
                                    <?= number_format((float)$product['average_rating'], 1) ?> &#9733;
                                    <span style="color: #6c757d;">(<?= (int)$product['total_reviews'] ?>)</span>
                                </div>
                            </div>
                            
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                                    <?php $stock_quantity = (int)$product['stock_quantity']; ?>
                                    <span class="price">$<?= number_format((float)$product['base_price'], 2) ?></span>
                                    <span style="font-size: 11px; color: <?= $stock_quantity > 0 ? '#28a745' : '#dc3545' ?>; font-weight: bold;">
                                        <?= $stock_quantity > 0 ? $stock_quantity . ' in stock' : 'Out of stock' ?>
                                    </span>
                                </div>
                                <a href="product_detail.php?id=<?= e($product['product_id']) ?>" class="btn" style="display: block; text-align: center; padding: 8px; font-size: 13px;">
                                    View Details
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php include 'includes/footer.php'; ?>
