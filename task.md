# Phone Accessories E-Commerce System - Task List (Pure PHP & SQLite Pivot)

This document outlines the development tasks required to implement the Phone Accessories E-Commerce System, utilizing a 100% Native/Pure PHP stack for both frontend rendering and backend logic.

## Phase 1: Project Architecture & Core Setup
- [ ] Initialize vanilla PHP directory structure (e.g., `public/`, `includes/`, `config/`, `assets/`, `database/`).
- [ ] Secure the `database/` directory by creating a `.htaccess` file containing `Deny from all` to strictly block unauthorized direct URL downloads of `database.sqlite`.
- [ ] Establish ID strategy: Use sequential IDs (`INTEGER PRIMARY KEY AUTOINCREMENT`) or implement a PHP UUID generator helper (36-char string) since SQLite lacks native UUIDs.
- [ ] Define initial SQLite schemas, mandating a `CHECK(quantity >= 0)` constraint on the `inventory` table to prevent negative stock numbers since SQLite lacks a native `UNSIGNED` attribute.
- [ ] Set up `config/database.php` to establish a secure PDO connection to `database/database.sqlite`. Ensure `PRAGMA foreign_keys = ON;` is executed immediately after connection to enforce cascading deletes and relational integrity.
- [ ] Implement a basic front-controller (`index.php`) or file-based routing system.
- [ ] Configure secure PHP session management (`session_start()`).
- [ ] Create shared UI layout templates (`header.php`, `footer.php`, `admin_layout.php`).
- [ ] Build core security utilities: Create a global sanitization helper function (e.g., `e()` utilizing `htmlspecialchars()`) for early XSS mitigation, alongside CSRF token generation.

## Phase 2: User Authentication & Profile (Frontend)
- [ ] Build `register.php` (Validate input, insert to `users`, handle `password_hash()`).
- [ ] Build `login.php` & `logout.php` (Verify `password_verify()`, set secure session variables).
- [ ] Build Forgot & Reset Password flows (Temporary token generation, email stub, update logic).
- [ ] Build `profile.php` (Read user data from session/DB).
- [ ] Implement Edit Profile functionality (Secure `UPDATE` via PDO).
- [ ] Implement Change Password feature.

## Phase 3: Admin Side - Core Management (Backend)
- [ ] Setup Admin authentication middleware/check (restrict access if `$_SESSION['role'] !== 'admin'`).
- [ ] Build Admin Dashboard layout & navigation.
- [ ] Build Category Management (CRUD UI & PDO queries for `categories`).
- [ ] Build Product Management (Add, Edit, Delete, View `products`).
- [ ] Implement Image Upload logic (Handle `$_FILES`, move to local folder, insert reference to `product_images`).
- [ ] Build Product Attributes Management.
- [ ] Build Inventory Management (Track stock levels, manual updates).
- [ ] Implement Low Stock Alerts logic and dashboard view.
- [ ] Build User Management (View customers, edit status, disable/delete).

## Phase 4: Product Catalog & Browsing (Frontend)
- [ ] Build `index.php` (Homepage showcasing categories/featured products).
- [ ] Build Product Listing Page (`products.php`) with multi-product display logic.
- [ ] Implement Product Search (SQL `LIKE` queries).
- [ ] Implement Category Filtering (SQL `WHERE category_id = ?`).
- [ ] Implement Sorting options (Price, Name via SQL `ORDER BY`).
- [ ] Create and utilize the `v_product_details` SQLite Database View to handle complex product, image, and inventory relationships natively.
- [ ] Build Product Details Page (`product_detail.php` fetching from `v_product_details` with simple `SELECT` queries instead of messy hardcoded JOIN strings).

## Phase 5: Shopping Cart & Checkout (Frontend)
- [ ] Create and utilize the `v_cart_items` SQLite Database View to handle complex multi-table relationships between cart items and products natively.
- [ ] Build Shopping Cart Logic strictly using a **Database-Backed Shopping Cart** (`carts` and `cart_items` tables) to maintain architectural consistency and support robust PDO Transactions (`$pdo->beginTransaction()`). Completely eliminate session-based alternatives like `$_SESSION['cart']`.
- [ ] Build Cart UI (View cart, alter quantities, remove products, "Save for Later").
- [ ] Implement Coupon Application (Check `coupons` table for validity and expiration).
- [ ] Build Checkout Step 1: Manage & Select Shipping Address.
- [ ] Build Checkout Step 2: Delivery & Payment Method Selection.
- [ ] **Implement Order Confirmation Transaction:** Snapshot cart to `orders` and `order_items`, reduce `inventory` stock, clear cart (Wrap in PDO Transaction `$pdo->beginTransaction()`).
- [ ] Build Order History & Tracking Status views for the user profile.

## Phase 6: Reviews & Order Fulfillment (Mixed)
- [ ] Build User Add Review UI (Insert to `reviews` table, verifying user actually purchased via `order_items`).
- [ ] Display Ratings & Reviewers on `product_detail.php`.
- [ ] Build Admin Order Management (View all orders, update status, cancel/refund processing).
- [ ] Build Admin Review Management (View, moderate, delete reviews).

## Phase 7: Deployment, Security & Polish
- [ ] Security Audit: Ensure 100% Prepared Statements (PDO) across the application to prevent SQL injection.
- [ ] Complete CSS styling and JavaScript enhancements for forms.
- [ ] Final E2E manual testing of registration, cart, checkout, and admin flows.