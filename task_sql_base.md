# Phone Accessories E-Commerce System - Task List (Native PHP & MariaDB/MySQL)

This document outlines the development tasks required to implement the system using a strictly File-Based Native PHP architecture. All business logic relies heavily on Raw SQL, Database Views, and PDO against a MariaDB/MySQL database (XAMPP environment), completely avoiding session-based data structures for critical domains like the shopping cart.

## Phase 1: Core Architecture & Setup
- [x] Initialize vanilla PHP directory structure (`includes/`, `assets/`, and root files like `index.php`).
- [x] Establish secure PDO connection in `includes/db.php` connecting to a MariaDB/MySQL database (e.g., in XAMPP) using `charset=utf8mb4` and `PDO::ERRMODE_EXCEPTION`.
- [x] Create a global sanitization helper function in `includes/helpers.php` (e.g., `function e($str) { return htmlspecialchars($str, ENT_QUOTES, 'UTF-8'); }`) to enforce XSS mitigation from the start.
- [x] Implement `includes/header.php` and `includes/footer.php` to handle shared layouts and CSS/JS includes.
- [x] Implement global session initialization (`session_start()`) purely for storing `user_id` and auth state (No business data in sessions).
- [x] Establish strict rule: **All** SQL variables must use PDO Prepared Statements (`$stmt->prepare()`, `$stmt->execute()`) to prevent SQL Injection.

## Phase 2: User Authentication & Profiles (File-Based: `register.php`, `login.php`, `profile.php`)
- [x] **Database View Creation:** Create `v_user_profiles` view joining `users` and `addresses` tables to simplify queries.
- [x] Build User Registration (`register.php`): Execute `INSERT INTO users` utilizing `password_hash()` for security.
- [x] Build User Login (`login.php`): Query `SELECT * FROM users WHERE email = ?` and verify using `password_verify()`. Update `last_login` timestamp upon success.
- [x] Build User Profile (`profile.php`): Fetch profile info cleanly using `SELECT * FROM v_user_profiles WHERE user_id = ?`.
- [x] Implement Edit Profile: Execute raw `UPDATE users SET full_name = ?, phone = ? WHERE user_id = ?`.
- [x] Implement Address Management (`addresses.php`): Full CRUD logic directly mapping to the `addresses` table, with logic to toggle the `is_default` flag.

## Phase 3: Catalog & Search (File-Based: `products.php`, `product_detail.php`)
- [x] **Database View Creation:** Create `v_product_list` and `v_product_details` views to seamlessly encapsulate massive `JOIN`s across `products`, `categories`, `product_images`, `product_attributes`, and average `reviews`.
- [x] Build Homepage (`index.php`): Query featured products cleanly via `SELECT * FROM v_product_list LIMIT 8`.
- [x] Build Product Listing (`products.php`): Fetch active listings using `SELECT * FROM v_product_list`. Dynamically append `WHERE name LIKE ?` or `WHERE category_id = ?` based on GET parameters.
- [x] Build Product Details (`product_detail.php`): Render the complete Product Detail Page cleanly using `v_product_details` and a prepared product ID parameter.

## Phase 4: Database-Backed Shopping Cart (File-Based: `cart.php`, `cart_action.php`)
- [ ] **Database View Creation:** Create `v_cart_items` view joining `cart_items`, `products`, and `product_images`.
- [ ] Initialize Cart: When a user logs in (or visits), query `SELECT cart_id FROM carts WHERE user_id = ?`. If none exists, `INSERT INTO carts`.
- [ ] Build Add to Cart: Utilize MySQL native syntax: `INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE quantity = quantity + 1`.
- [ ] Build Cart View (`cart.php`): Fetch user cart cleanly via `SELECT * FROM v_cart_items WHERE cart_id = ?`.
- [ ] Calculate Cart Totals: Use raw SQL aggregation against the DB (e.g., `SUM(quantity * base_price)`) instead of calculating inside a PHP loop.
- [ ] Build Update/Remove Cart Items: Execute `UPDATE cart_items SET quantity = ?` or `DELETE FROM cart_items`.

## Phase 5: Secure Checkout & Transactions (File-Based: `checkout.php`, `process_order.php`)
- [ ] Build Checkout UI (`checkout.php`): Fetch the user's `addresses` and evaluate requested `coupons`.
- [ ] Implement Coupon Logic: Query `SELECT * FROM coupons WHERE code = ? AND active = 1 AND expires_at > CURRENT_TIMESTAMP` to apply discount math natively.
- [ ] **Implement Order Finalization (Critical Transaction in `process_order.php`):**
  - [ ] Initialize `$pdo->beginTransaction()`.
  - [ ] Run `INSERT INTO orders` retrieving the new `order_id` (via `lastInsertId()`).
  - [ ] Execute `INSERT INTO order_items` by mapping cart data to the current `products` base price constraints.
  - [ ] Execute `UPDATE inventory SET quantity = quantity - ? WHERE product_id = ?` ensuring it doesn't drop below 0.
  - [ ] Execute `DELETE FROM cart_items WHERE cart_id = ?` to clear the cart.
  - [ ] Execute `$pdo->commit()`. If *any* step fails (e.g. inventory hit 0), throw Exception and execute `$pdo->rollBack()`.
- [ ] Build Order History (`orders.php`): Query orders mapped with `order_items` for user reference (consider an optional `v_order_history` view).

## Phase 6: Admin Dashboard (File-Based: `admin/index.php`, `admin/products.php`, etc.)
- [ ] Build Admin Middleware: Redirect immediately if `SELECT role FROM users` does not equal `admin`.
- [ ] Build Admin Product Management: Provide native HTML forms that execute `INSERT`, `UPDATE`, and `DELETE` on the `products` table and handle `UPLOAD` references to `product_images`.
- [ ] Build Inventory Management view: Query `SELECT * FROM inventory WHERE quantity <= low_stock_threshold` to visualize warning states.
- [ ] Build Admin Order Management: Update `orders` status directly via SQL `UPDATE`. Handle mock refunds in `payments` tracking table.
- [ ] Build Admin Review Moderation: Read raw `reviews` tables and execute `UPDATE reviews SET visible = 0` for disabled flags.

## Phase 7: Deployment & Security Audit
- [ ] Security Sweep: Manually verify `$stmt->prepare()` exists on *all* endpoints that take user inputs (`$_GET`, `$_POST`).
- [ ] XSS Audit: Verify all visual renderings of user/DB data are wrapped in the `e()` helper function created in Phase 1.
- [ ] Clean up redundant unused code (e.g. Python scripts/Flask `requirements.txt`).
