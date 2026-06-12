SET FOREIGN_KEY_CHECKS = 0;

-- Re-importing this file rebuilds the schema and deletes all existing data.
-- Views must be removed before their underlying tables.
DROP VIEW IF EXISTS `v_product_details`;
DROP VIEW IF EXISTS `v_product_list`;
DROP VIEW IF EXISTS `v_user_profiles`;

-- Drop child tables first
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `product_images`;
DROP TABLE IF EXISTS `product_attributes`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `inventory`;
DROP TABLE IF EXISTS `cart_items`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `carts`;
DROP TABLE IF EXISTS `addresses`;
DROP TABLE IF EXISTS `coupons`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- =========================
-- Parent tables first
-- =========================

CREATE TABLE `users` (
  `user_id` VARCHAR(36) PRIMARY KEY,
  `email` VARCHAR(255) UNIQUE NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(255),
  `phone` VARCHAR(255),
  `role` VARCHAR(255) NOT NULL,
  `status` VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_by` VARCHAR(36),
  `last_login` TIMESTAMP NULL,
  `status_reason` VARCHAR(255),
  `violation_count` INTEGER DEFAULT 0,
  FOREIGN KEY (`updated_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `categories` (
  `category_id` VARCHAR(36) PRIMARY KEY,
  `parent_id` VARCHAR(36),
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) UNIQUE,
  `description` VARCHAR(255),
  FOREIGN KEY (`parent_id`) REFERENCES `categories` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `coupons` (
  `coupon_id` VARCHAR(36) PRIMARY KEY,
  `code` VARCHAR(255) UNIQUE NOT NULL,
  `discount_type` VARCHAR(255),
  `discount_value` REAL NOT NULL,
  `expires_at` TIMESTAMP NULL,
  `active` INTEGER
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================
-- Tables depending on users/categories/coupons
-- =========================

CREATE TABLE `addresses` (
  `address_id` VARCHAR(36) PRIMARY KEY,
  `user_id` VARCHAR(36) NOT NULL,
  `label` VARCHAR(255),
  `street` VARCHAR(255),
  `city` VARCHAR(255),
  `country` VARCHAR(255),
  `postal_code` VARCHAR(255),
  `is_default` INTEGER,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `carts` (
  `cart_id` VARCHAR(36) PRIMARY KEY,
  `user_id` VARCHAR(36) UNIQUE NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `products` (
  `product_id` VARCHAR(36) PRIMARY KEY,
  `category_id` VARCHAR(36) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) UNIQUE,
  `description` VARCHAR(255),
  `base_price` REAL NOT NULL,
  `status` VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================
-- Product/cart related tables
-- =========================

CREATE TABLE `cart_items` (
  `cart_item_id` VARCHAR(36) PRIMARY KEY,
  `cart_id` VARCHAR(36) NOT NULL,
  `product_id` VARCHAR(36) NOT NULL,
  `quantity` INTEGER NOT NULL,
  `saved_for_later` INTEGER,
  FOREIGN KEY (`cart_id`) REFERENCES `carts` (`cart_id`),
  FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `inventory` (
  `inventory_id` VARCHAR(36) PRIMARY KEY,
  `product_id` VARCHAR(36) UNIQUE NOT NULL,
  `quantity` INTEGER NOT NULL,
  `low_stock_threshold` INTEGER,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `product_attributes` (
  `product_attribute_id` VARCHAR(36) PRIMARY KEY,
  `product_id` VARCHAR(36) NOT NULL,
  `name` VARCHAR(255),
  `value` VARCHAR(255),
  FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `product_images` (
  `product_image_id` VARCHAR(36) PRIMARY KEY,
  `product_id` VARCHAR(36) NOT NULL,
  `url` VARCHAR(255) NOT NULL,
  `is_primary` INTEGER,
  `sort_order` INTEGER,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================
-- Order related tables
-- =========================

CREATE TABLE `orders` (
  `order_id` VARCHAR(36) PRIMARY KEY,
  `user_id` VARCHAR(36) NOT NULL,
  `address_id` VARCHAR(36) NOT NULL,
  `coupon_id` VARCHAR(36),
  `status` VARCHAR(255),
  `delivery_method` VARCHAR(255),
  `subtotal` REAL,
  `discount` REAL,
  `total` REAL,
  `placed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `visible_to_user` INTEGER,
  `payment_expired_at` TIMESTAMP NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  FOREIGN KEY (`address_id`) REFERENCES `addresses` (`address_id`),
  FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`coupon_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `order_items` (
  `order_item_id` VARCHAR(36) PRIMARY KEY,
  `order_id` VARCHAR(36) NOT NULL,
  `product_id` VARCHAR(36) NOT NULL,
  `quantity` INTEGER NOT NULL,
  `unit_price` REAL NOT NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`),
  FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `payments` (
  `payment_id` VARCHAR(36) PRIMARY KEY,
  `order_id` VARCHAR(36) NOT NULL,
  `payment_method` VARCHAR(255) NOT NULL,
  `payment_status` VARCHAR(255) NOT NULL,
  `amount` REAL NOT NULL,
  `transaction_id` VARCHAR(36) UNIQUE,
  `paid_at` TIMESTAMP NULL,
  `refund_amount` REAL,
  `refund_at` TIMESTAMP NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `reviews` (
  `review_id` VARCHAR(36) PRIMARY KEY,
  `user_id` VARCHAR(36) NOT NULL,
  `product_id` VARCHAR(36) NOT NULL,
  `order_id` VARCHAR(36),
  `order_item_id` VARCHAR(36),
  `rating` INTEGER NOT NULL,
  `body` TEXT,
  `visible` INTEGER,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `moderated_by` VARCHAR(36),
  `moderated_at` TIMESTAMP NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`),
  FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`order_item_id`),
  FOREIGN KEY (`moderated_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;