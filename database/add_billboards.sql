-- Drop table if it exists
DROP TABLE IF EXISTS `billboards`;

-- Create billboards table
CREATE TABLE `billboards` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL UNIQUE,
  `title` VARCHAR(255),
  `description` TEXT,
  `button_text` VARCHAR(50) NULL,
  `image_path` VARCHAR(255),
  `link_type` ENUM('product', 'category', 'none') DEFAULT 'none',
  `product_id` VARCHAR(36) NULL,
  `category_id` VARCHAR(36) NULL,
  `active` TINYINT(1) DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Billboards are managed from the admin area.
