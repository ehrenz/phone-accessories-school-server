# Backend Task List (Flask + PyMySQL)

## 1. Setup & Infrastructure
- [x] Initialize Flask base application (`backend/app.py`).
- [x] Set up PyMySQL connection pool/factory in `backend/config.py`.
- [x] Load environment variables (`.env`) for DB credentials and JWT secrets.
- [x] Test direct database connection and raw SQL execution.

## 2. User & Auth API
- [x] Implement User Registration API (raw SQL `INSERT`, password hashing via passlib/werkzeug).
- [x] Implement Login API (verify password, update `last_login`, generate JWT).
- [x] Implement custom Flask decorator (e.g., `@require_auth`) to protect routes via JWT.
- [x] Implement Profile APIs (Read/Update details via `UPDATE`).
- [ ] Implement Address APIs (CRUD on `addresses` handling `is_default` logic).
- [ ] Implement Admin User Management APIs (list users, modify roles/status).

## 3. Catalog & Inventory API
- [ ] Implement Category APIs (CRUD SQL, hierarchical queries*_if needed*).
- [ ] Implement Product List/Search API (raw `JOIN` with categories/images, `LIMIT`/ `offset` pagination, `LIKE` searches).
- [ ] Implement Product Detail API (fetch product, attributes, and primary images).
- [ ] Implement Inventory tracking APIs (fetch stock levels, trigger "Low Stock" alerts).

## 4. Cart & Checkout API (Core Transaction Layer)
- [ ] Implement Cart APIs (Create cart, fetch user's cart).
- [ ] Implement Cart Items APIs (Add, update quantity, remove via `INSERT` / `UPDATE` / `DELETE` on SQL tables).
- [ ] Implement Coupon validation API (check expiration and active status).
- [ ] **Implement Confirm Order Transaction:**
-   [ ] Start DB transaction (`connection.begin()`).
-   [ ] Lock inventory row (`SELECT quantity FROM inventory WHERE product_id = %s FOR UPDATE`).
-   [ ] Calculate total prices against cart items.
-   [ ] Insert into `orders` and `order_items`.
-   [ ] Deduct stock from `inventory`.
-   [ ] Commit (or rollback on failure/insufficient stock).
- [ ] Build Payment APIs (mock integration, update order status logic).
- [ ] Build Order History (User) and Order Management (Admin) APIs.

## 5. Reviews API
- [ ] Implement Submit Review API (verify purchase via `orders`/`order_items` SQL `JOIN` before insertion).
- [ ] Implement Get Reviews API (fetch visible reviews, calculate average rating).
- [ ] Implement Admin Review Moderation APIs (Delete/Hide, update `visible`, `moderated_by`).