DROP VIEW IF EXISTS `v_cart_items`;
DROP VIEW IF EXISTS `v_product_details`;
DROP VIEW IF EXISTS `v_product_list`;
DROP VIEW IF EXISTS `v_user_profiles`;

create or replace view `v_user_profiles` as
select 
  u.user_id, 
  u.email, 
  u.full_name, 
  u.phone, 
  u.role, 
  u.status, 
  u.created_at,
  a.address_id,
  a.label as address_label,
  a.street,
  a.city,
  a.country,
  a.postal_code
from `users` u
left join `addresses` a on u.user_id = a.user_id and a.is_default = 1;

-- View for Product Listing (Catalog)
CREATE OR REPLACE VIEW `v_product_list` AS
SELECT 
    p.product_id,
    p.category_id,
    p.name,
    p.slug,
    p.base_price,
    p.status,
    p.created_at,
    c.name AS category_name,
    (
        SELECT pi.url
        FROM product_images pi
        WHERE pi.product_id = p.product_id
          AND pi.is_primary = 1
        ORDER BY pi.sort_order ASC, pi.product_image_id ASC
        LIMIT 1
    ) AS primary_image_url,
    COALESCE((
        SELECT AVG(r.rating)
        FROM reviews r
        WHERE r.product_id = p.product_id
          AND r.visible = 1
    ), 0) AS average_rating,
    (
        SELECT COUNT(*)
        FROM reviews r
        WHERE r.product_id = p.product_id
          AND r.visible = 1
    ) AS total_reviews,
    COALESCE(i.quantity, 0) AS stock_quantity
FROM `products` p
LEFT JOIN `categories` c ON p.category_id = c.category_id
LEFT JOIN `inventory` i ON p.product_id = i.product_id;

-- View for Product Details (Comprehensive metadata)
CREATE OR REPLACE VIEW `v_product_details` AS
SELECT 
    p.product_id,
    p.category_id,
    p.name,
    p.slug,
    p.description,
    p.base_price,
    p.status,
    p.created_at,
    c.name AS category_name,
    c.slug AS category_slug,
    (
        SELECT pi.url
        FROM product_images pi
        WHERE pi.product_id = p.product_id
          AND pi.is_primary = 1
        ORDER BY pi.sort_order ASC, pi.product_image_id ASC
        LIMIT 1
    ) AS primary_image_url,
    COALESCE((
        SELECT AVG(r.rating)
        FROM reviews r
        WHERE r.product_id = p.product_id
          AND r.visible = 1
    ), 0) AS average_rating,
    (
        SELECT COUNT(*)
        FROM reviews r
        WHERE r.product_id = p.product_id
          AND r.visible = 1
    ) AS total_reviews,
    COALESCE(i.quantity, 0) AS stock_quantity,
    (
        SELECT GROUP_CONCAT(
            CONCAT(pa.name, ': ', pa.value)
            ORDER BY pa.name, pa.product_attribute_id
            SEPARATOR ' | '
        )
        FROM product_attributes pa
        WHERE pa.product_id = p.product_id
    ) AS attributes_list
FROM `products` p
LEFT JOIN `categories` c ON p.category_id = c.category_id
LEFT JOIN `inventory` i ON p.product_id = i.product_id;

DROP VIEW IF EXISTS v_cart_items;

CREATE VIEW v_cart_items AS
SELECT
    ci.cart_item_id,
    ci.cart_id,
    ci.product_id,
    ci.quantity,
    ci.saved_for_later,
    p.name,
    p.base_price,
    p.status,
    COALESCE(i.quantity, 0) AS stock_quantity,
    pi.url AS image_url,
    (ci.quantity * p.base_price) AS line_total
FROM cart_items ci
JOIN products p ON ci.product_id = p.product_id
LEFT JOIN inventory i ON p.product_id = i.product_id
LEFT JOIN product_images pi
    ON p.product_id = pi.product_id
    AND pi.is_primary = 1;