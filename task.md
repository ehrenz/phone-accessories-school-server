# Phone Accessories E-Commerce System - Task List

This document outlines the development tasks required to implement the Phone Accessories E-Commerce System, based on the functional architecture and database schema.

## Phase 1: Project Setup & Infrastructure
- [ ] Initialize code repository and version control.
- [ ] Set up the database and execute `phone_accessories.sql` to create the initial schema.
- [ ] Set up backend environment (`backend/app.py`, `backend/config.py`, establish database connections).
- [ ] Ensure `requirements.txt` includes necessary dependencies (ORM, Web Framework, JWT, password hashing).
- [ ] Set up the frontend application boilerplate and routing.

## Phase 2: Backend API Development

### 2.1 User & Auth API (`users`, `addresses` tables)
- [ ] Implement User Registration API (hash password, save to `users`).
- [ ] Implement Login/Logout API (JWT/Session management, update `last_login`).
- [ ] Implement Password Reset/Forgot Password flow.
- [ ] Implement User Profile management APIs (read/update details).
- [ ] Implement Address management APIs (CRUD on `addresses`, handle `is_default`).
- [ ] Implement Admin APIs for User Management (promote to admin, disable/delete user, update `status_reason`, track `violation_count`).

### 2.2 Product & Inventory API (`products`, `categories`, `product_images`, `product_attributes`, `inventory`)
- [ ] Implement Category APIs (CRUD, nested parent/child categories, slug generation).
- [ ] Implement Product APIs (CRUD, handle `slug`, `status`, base price).
- [ ] Implement Product Browsing APIs (List with pagination, Search by name/description, Filter by categories, Sort).
- [ ] Implement Product Images API (Upload, mark `is_primary`, sorting).
- [ ] Implement Product Attributes API (Add/update/remove color, material, etc.).
- [ ] Implement Inventory APIs (track/update quantity, `low_stock_threshold` alerts).

### 2.3 Cart & Checkout API (`carts`, `cart_items`, `coupons`, `orders`, `order_items`, `payments`)
- [ ] Implement Cart APIs (Create cart, fetch user's cart).
- [ ] Implement Cart Items APIs (Add to cart, update quantity, remove, `saved_for_later` parsing).
- [ ] Implement Coupon APIs (Validate code, check `expires_at`, active status, calculate discount).
- [ ] Implement Order placement API (Convert cart to order, snapshot prices to `order_items`, link `address_id` and `coupon_id`).
- [ ] Implement Payment APIs (Mock/Stripe integration, update `payments` table, handle `payment_status` changing to/from pending, paid, failed, refund logic).
- [ ] Implement Order tracking/History APIs for users.
- [ ] Implement Admin Order Management APIs (Update status, cancel, refund processing).

### 2.4 Reviews API (`reviews` table)
- [ ] Implement Review creation API for users (validate purchase via `order_id`/`order_item_id`).
- [ ] Implement Product Review retrieval API (fetch visible reviews, calculate average rating).
- [ ] Implement Admin Review Moderation APIs (Delete/Hide, update `visible`, `moderated_by`, `moderated_at`).

---

## Phase 3: Frontend Development (User Side)

### 3.1 Authentication & Profile
- [ ] Build Login & Registration pages.
- [ ] Build Forgot/Reset Password UI.
- [ ] Build User Profile Dashboard (View/Edit Info, Manage Addresses).
- [ ] Build Change Password UI.

### 3.2 Product Catalog
- [ ] Build Homepage with category highlights and featured products.
- [ ] Build Product Listing Page (PLP) with searching, category filtering, and sorting components.
- [ ] Build Product Detail Page (PDP) showing images, attributes, price, inventory status, and description.

### 3.3 Cart & Checkout
- [ ] Build Shopping Cart slide-out/page (update quantities, remove items, move to "Save for Later").
- [ ] Build Checkout Flow Step 1: Shipping Address Selection/Creation.
- [ ] Build Checkout Flow Step 2: Delivery & Payment Method selection.
- [ ] Build Checkout Flow Step 3: Order Summary & Coupon application.
- [ ] Build Order Confirmation Page.
- [ ] Build Order History & Tracking pages for users.

### 3.4 Reviews
- [ ] Build Review submission form on complete orders.
- [ ] Display Reviews list and aggregated ratings on the Product Detail Page.

---

## Phase 4: Frontend Development (Admin Side)

### 4.1 Dashboard & Navigation
- [ ] Build Admin Dashboard layout with sidebar navigation.

### 4.2 Product & Inventory Management
- [ ] Build Product listing table with search/filter capabilities.
- [ ] Build Add/Edit Product form (including Image upload component, Attributes dynamic fields).
- [ ] Build Category Management UI (Tree view, add/edit/delete nodes).
- [ ] Build Inventory Management UI (show stock levels, highlight low stock alerts).

### 4.3 Order & Review Management
- [ ] Build Orders view (filter by status, view details, process refunds).
- [ ] Build Reviews moderation queue (Hide, delete, warning capabilities).

### 4.4 User & System Management
- [ ] Build User Management UI (View all customers, edit status, view violations).
- [ ] Build Coupons Management UI (Create, configure discount value/type, set expirations).

---

## Phase 5: Integration, Testing & Deployment
- [ ] Connect Frontend to Backend APIs with API client (e.g., Axios/Fetch).
- [ ] Conduct E2E formatting and validation (testing full cart & checkout flow).
- [ ] Perform security and access reviews (ensure users cannot access Admin APIs).
- [ ] Fix final bugs and ready for production deployment.
