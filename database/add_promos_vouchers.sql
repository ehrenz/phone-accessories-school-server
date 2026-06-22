CREATE TABLE IF NOT EXISTS `promotions` (
  `promotion_id` VARCHAR(36) PRIMARY KEY,
  `promotion_name` VARCHAR(255) NOT NULL,
  `target_type` ENUM('product', 'category') NOT NULL,
  `target_id` VARCHAR(36) NOT NULL,
  `discount_percent` DECIMAL(5,2) NOT NULL,
  `start_date` DATETIME NOT NULL,
  `end_date` DATETIME NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `voucher_settings` (
  `setting_id` INT AUTO_INCREMENT PRIMARY KEY,
  `spending_threshold` DECIMAL(10,2) NOT NULL DEFAULT 2000,
  `voucher_percent` DECIMAL(5,2) NOT NULL DEFAULT 5,
  `max_stack_percent` DECIMAL(5,2) NOT NULL DEFAULT 20,
  `min_purchase_amount` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `min_purchase_1_voucher` DECIMAL(10,2) NOT NULL DEFAULT 500,
  `min_purchase_2_vouchers` DECIMAL(10,2) NOT NULL DEFAULT 1000,
  `min_purchase_3_vouchers` DECIMAL(10,2) NOT NULL DEFAULT 1500,
  `min_purchase_4_vouchers` DECIMAL(10,2) NOT NULL DEFAULT 2000,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `voucher_settings` (`spending_threshold`, `voucher_percent`, `max_stack_percent`, `min_purchase_amount`, `min_purchase_1_voucher`, `min_purchase_2_vouchers`, `min_purchase_3_vouchers`, `min_purchase_4_vouchers`, `is_active`)
SELECT 2000, 5, 20, 0, 500, 1000, 1500, 2000, 1
WHERE NOT EXISTS (SELECT 1 FROM `voucher_settings`);

CREATE TABLE IF NOT EXISTS `user_vouchers` (
  `voucher_id` VARCHAR(36) PRIMARY KEY,
  `user_id` VARCHAR(36) NOT NULL,
  `voucher_percent` DECIMAL(5,2) NOT NULL,
  `is_used` TINYINT(1) NOT NULL DEFAULT 0,
  `earned_from_threshold` DECIMAL(10,2) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `used_at` DATETIME NULL,
  `order_id_used` VARCHAR(36) NULL,
  INDEX (`user_id`),
  INDEX (`order_id_used`),
  CONSTRAINT `user_vouchers_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `user_vouchers_order_fk` FOREIGN KEY (`order_id_used`) REFERENCES `orders` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
