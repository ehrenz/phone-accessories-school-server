-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- 主機： 127.0.0.1
-- 產生時間： 2026-06-19 14:03:06
-- 伺服器版本： 10.4.32-MariaDB
-- PHP 版本： 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- 資料庫： `phone_accessories`
--

-- --------------------------------------------------------

--
-- 資料表結構 `addresses`
--

CREATE TABLE `addresses` (
  `address_id` varchar(36) NOT NULL,
  `user_id` varchar(36) NOT NULL,
  `label` varchar(255) DEFAULT NULL,
  `street` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `country` varchar(255) DEFAULT NULL,
  `postal_code` varchar(255) DEFAULT NULL,
  `is_default` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 資料表結構 `carts`
--

CREATE TABLE `carts` (
  `cart_id` varchar(36) NOT NULL,
  `user_id` varchar(36) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- 傾印資料表的資料 `carts`
--

INSERT INTO `carts` (`cart_id`, `user_id`, `created_at`, `updated_at`) VALUES
('8bdb3358-8644-4b35-b902-20c113082768', '8c7a1324-d5d3-4bb4-8bd6-727de3f3a626', '2026-06-19 06:33:16', '2026-06-19 06:33:16'),
('914aecc6-ed7a-4d74-9a5e-27ef30b21191', '165c32c4-0d2f-4959-ba98-4dc00183ffe0', '2026-06-13 07:06:10', '2026-06-13 07:06:10'),
('c62377bc-79ad-4d8c-a4bc-134d717d26be', '8c5300dd-1e1f-4ad8-92d1-484f1e5659b9', '2026-06-19 01:57:00', '2026-06-19 01:57:00');

-- --------------------------------------------------------

--
-- 資料表結構 `cart_items`
--

CREATE TABLE `cart_items` (
  `cart_item_id` varchar(36) NOT NULL,
  `cart_id` varchar(36) NOT NULL,
  `product_id` varchar(36) NOT NULL,
  `quantity` int(11) NOT NULL,
  `saved_for_later` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 資料表結構 `categories`
--

CREATE TABLE `categories` (
  `category_id` varchar(36) NOT NULL,
  `parent_id` varchar(36) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- 傾印資料表的資料 `categories`
--

INSERT INTO `categories` (`category_id`, `parent_id`, `name`, `slug`, `description`) VALUES
('775a1df9-66fb-11f1-927a-d8bbc1247427', NULL, '充電設備', 'charging', '充電相關商品'),
('77602623-66fb-11f1-927a-d8bbc1247427', NULL, '電源設備', 'power', '行動電源與供電設備'),
('77602862-66fb-11f1-927a-d8bbc1247427', NULL, '音訊設備', 'audio', '耳機與音訊配件'),
('7761622f-66fb-11f1-927a-d8bbc1247427', NULL, '保護配件', 'protection', '手機保護用品'),
('77616608-66fb-11f1-927a-d8bbc1247427', NULL, '手機周邊', 'accessories', '其他手機周邊');

-- --------------------------------------------------------

--
-- 資料表結構 `coupons`
--

CREATE TABLE `coupons` (
  `coupon_id` varchar(36) NOT NULL,
  `code` varchar(255) NOT NULL,
  `discount_type` varchar(255) DEFAULT NULL,
  `discount_value` double NOT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `active` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 資料表結構 `inventory`
--

CREATE TABLE `inventory` (
  `inventory_id` varchar(36) NOT NULL,
  `product_id` varchar(36) NOT NULL,
  `quantity` int(11) NOT NULL,
  `low_stock_threshold` int(11) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- 傾印資料表的資料 `inventory`
--

INSERT INTO `inventory` (`inventory_id`, `product_id`, `quantity`, `low_stock_threshold`, `updated_at`) VALUES
('290c95b7-c8b4-41df-b899-180f969c1008', 'a015c126-66f9-11f1-927a-d8bbc1247427', 0, 5, '2026-06-19 06:47:18'),
('58559719-28b3-433f-85e3-0d89ba6eced9', 'a01754dc-66f9-11f1-927a-d8bbc1247427', 0, 5, '2026-06-19 05:19:45'),
('6f0e9442-aef2-4d17-8087-76a65f6111b7', 'a015cec9-66f9-11f1-927a-d8bbc1247427', 0, 5, '2026-06-19 05:20:02'),
('8b7c19fd-765a-4fc9-ae2f-229e0400e0d9', 'a0175aca-66f9-11f1-927a-d8bbc1247427', 0, 5, '2026-06-19 06:47:40'),
('d1fbc6ed-e280-4958-bbbd-4ab705cf7ecd', 'a00f6a8e-66f9-11f1-927a-d8bbc1247427', 0, 5, '2026-06-19 06:44:32'),
('d3a7f286-31ef-4a88-bd7e-8c168be508f9', 'a0175ca1-66f9-11f1-927a-d8bbc1247427', 0, 5, '2026-06-19 06:46:48'),
('e9f0127c-89cf-4bae-980b-cce7ab3c66e0', 'a0176327-66f9-11f1-927a-d8bbc1247427', 0, 5, '2026-06-19 05:17:53'),
('f679b404-4bc9-43e8-b536-ed2d56242c64', 'a01758cb-66f9-11f1-927a-d8bbc1247427', 0, 5, '2026-06-19 06:45:02'),
('fd520df6-5e06-4d71-b96a-fb8a649f248b', 'a015c55b-66f9-11f1-927a-d8bbc1247427', 0, 5, '2026-06-19 06:47:29');

-- --------------------------------------------------------

--
-- 資料表結構 `orders`
--

CREATE TABLE `orders` (
  `order_id` varchar(36) NOT NULL,
  `user_id` varchar(36) NOT NULL,
  `address_id` varchar(36) NOT NULL,
  `coupon_id` varchar(36) DEFAULT NULL,
  `status` varchar(255) DEFAULT NULL,
  `delivery_method` varchar(255) DEFAULT NULL,
  `subtotal` double DEFAULT NULL,
  `discount` double DEFAULT NULL,
  `total` double DEFAULT NULL,
  `placed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `visible_to_user` int(11) DEFAULT NULL,
  `payment_expired_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 資料表結構 `order_items`
--

CREATE TABLE `order_items` (
  `order_item_id` varchar(36) NOT NULL,
  `order_id` varchar(36) NOT NULL,
  `product_id` varchar(36) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` double NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 資料表結構 `payments`
--

CREATE TABLE `payments` (
  `payment_id` varchar(36) NOT NULL,
  `order_id` varchar(36) NOT NULL,
  `payment_method` varchar(255) NOT NULL,
  `payment_status` varchar(255) NOT NULL,
  `amount` double NOT NULL,
  `transaction_id` varchar(36) DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `refund_amount` double DEFAULT NULL,
  `refund_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 資料表結構 `products`
--

CREATE TABLE `products` (
  `product_id` varchar(36) NOT NULL,
  `category_id` varchar(36) NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `base_price` double NOT NULL,
  `status` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- 傾印資料表的資料 `products`
--

INSERT INTO `products` (`product_id`, `category_id`, `name`, `slug`, `description`, `base_price`, `status`, `created_at`) VALUES
('a00f6a8e-66f9-11f1-927a-d8bbc1247427', '775a1df9-66fb-11f1-927a-d8bbc1247427', '充電器(充電線+充電頭)', 'product-1781851472', '充電線與充電頭組合', 399, 'active', '2026-06-13 07:29:34'),
('a015c126-66f9-11f1-927a-d8bbc1247427', '775a1df9-66fb-11f1-927a-d8bbc1247427', '充電頭', 'product-1781851638', 'USB充電頭', 199, 'active', '2026-06-13 07:29:34'),
('a015c55b-66f9-11f1-927a-d8bbc1247427', '775a1df9-66fb-11f1-927a-d8bbc1247427', '充電線', 'product-1781851649', '手機充電線', 99, 'active', '2026-06-13 07:29:34'),
('a015cec9-66f9-11f1-927a-d8bbc1247427', '775a1df9-66fb-11f1-927a-d8bbc1247427', '行動電源', 'product-1781846402', '大容量行動電源', 899, 'active', '2026-06-13 07:29:34'),
('a01754dc-66f9-11f1-927a-d8bbc1247427', '7761622f-66fb-11f1-927a-d8bbc1247427', '手機殼', 'product-1781846385', '防摔手機殼', 299, 'active', '2026-06-13 07:29:34'),
('a01758cb-66f9-11f1-927a-d8bbc1247427', '77602623-66fb-11f1-927a-d8bbc1247427', '耳機', 'product-1781851502', '有線耳機', 599, 'active', '2026-06-13 07:29:34'),
('a0175aca-66f9-11f1-927a-d8bbc1247427', '7761622f-66fb-11f1-927a-d8bbc1247427', '保護膜', 'product-1781851660', '鋼化玻璃保護膜', 199, 'active', '2026-06-13 07:29:34'),
('a0175ca1-66f9-11f1-927a-d8bbc1247427', '7761622f-66fb-11f1-927a-d8bbc1247427', '手機支架', 'product-1781851608', '桌面手機支架', 149, 'active', '2026-06-13 07:29:34'),
('a0175f6f-66f9-11f1-927a-d8bbc1247427', '77602862-66fb-11f1-927a-d8bbc1247427', '耳機轉接線', 'audio-adapter', '3.5mm耳機轉接線', 129, 'active', '2026-06-13 07:29:34'),
('a0176166-66f9-11f1-927a-d8bbc1247427', '7761622f-66fb-11f1-927a-d8bbc1247427', '鏡頭貼', 'camera-protector', '鏡頭保護貼', 99, 'active', '2026-06-13 07:29:34'),
('a0176327-66f9-11f1-927a-d8bbc1247427', '775a1df9-66fb-11f1-927a-d8bbc1247427', '快充頭', 'product-1781846273', '支援PD快充', 199, 'active', '2026-06-13 07:29:34');

-- --------------------------------------------------------

--
-- 資料表結構 `product_attributes`
--

CREATE TABLE `product_attributes` (
  `product_attribute_id` varchar(36) NOT NULL,
  `product_id` varchar(36) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `value` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 資料表結構 `product_images`
--

CREATE TABLE `product_images` (
  `product_image_id` varchar(36) NOT NULL,
  `product_id` varchar(36) NOT NULL,
  `url` varchar(255) NOT NULL,
  `is_primary` int(11) DEFAULT NULL,
  `sort_order` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- 傾印資料表的資料 `product_images`
--

INSERT INTO `product_images` (`product_image_id`, `product_id`, `url`, `is_primary`, `sort_order`) VALUES
('2b8f5074-9128-4db9-94a2-b73b2f1796f4', 'a01758cb-66f9-11f1-927a-d8bbc1247427', 'uploads/6a34e56e0c3ee_5d6d55ef.jpg', 1, 1),
('43ebd5e8-6ab1-45ec-b739-55453fd0bf26', 'a0175ca1-66f9-11f1-927a-d8bbc1247427', 'uploads/6a34e5d83b41f_7d1c514d.jpg', 1, 1),
('66f17bf9-8a60-4c83-9dd3-651eaf826284', 'a015c55b-66f9-11f1-927a-d8bbc1247427', 'uploads/6a34e6013f677_fc1233ef.jpg', 1, 1),
('775bd7b6-39d4-45fd-80d8-0bdf6a96faf4', 'a01754dc-66f9-11f1-927a-d8bbc1247427', 'uploads/6a34d171ef313_bad1f676.jpg', 1, 1),
('bc907722-1fa1-42ac-b4b8-49b4e8549cc0', 'a015cec9-66f9-11f1-927a-d8bbc1247427', 'uploads/6a34d182ae7a5_ac26415a.jpg', 1, 1),
('d20b0382-c6e6-408e-b1a0-6ca83d6ec3a5', 'a00f6a8e-66f9-11f1-927a-d8bbc1247427', 'uploads/6a34e550d44a5_485f4c9a.jpg', 1, 1),
('e97f414a-a152-49b4-8cc9-2a36e27c7cc2', 'a0175aca-66f9-11f1-927a-d8bbc1247427', 'uploads/6a34e60c07a8d_a490233e.jpg', 1, 1),
('eb587566-5a8d-4f42-8609-a3fd2b0fe15b', 'a015c126-66f9-11f1-927a-d8bbc1247427', 'uploads/6a34e5f69490c_66bb8ed5.jpg', 1, 1),
('fe341224-a41d-4766-834b-1cb715353962', 'a0176327-66f9-11f1-927a-d8bbc1247427', 'uploads/6a34d0fc25a0d_821a66b6.png', 1, 1);

-- --------------------------------------------------------

--
-- 資料表結構 `reviews`
--

CREATE TABLE `reviews` (
  `review_id` varchar(36) NOT NULL,
  `user_id` varchar(36) NOT NULL,
  `product_id` varchar(36) NOT NULL,
  `order_id` varchar(36) DEFAULT NULL,
  `order_item_id` varchar(36) DEFAULT NULL,
  `rating` int(11) NOT NULL,
  `body` text DEFAULT NULL,
  `visible` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `moderated_by` varchar(36) DEFAULT NULL,
  `moderated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 資料表結構 `users`
--

CREATE TABLE `users` (
  `user_id` varchar(36) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `role` varchar(255) NOT NULL,
  `status` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_by` varchar(36) DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `status_reason` varchar(255) DEFAULT NULL,
  `violation_count` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- 傾印資料表的資料 `users`
--

INSERT INTO `users` (`user_id`, `email`, `password_hash`, `full_name`, `phone`, `role`, `status`, `created_at`, `updated_by`, `last_login`, `status_reason`, `violation_count`) VALUES
('165c32c4-0d2f-4959-ba98-4dc00183ffe0', 'jimsamino@gmail.com', '$2y$10$f05oAUUjgG8msk9gEfyblOrdsiOmEnbdzSXtZBkqvBG6InY9VjtXi', 'jerry', NULL, 'customer', 'active', '2026-06-13 04:55:05', NULL, '2026-06-19 06:56:05', NULL, 0),
('8c5300dd-1e1f-4ad8-92d1-484f1e5659b9', 'gfkj2662@gmail.com', '$2y$10$KtkgTX4BW13IdbNWwi96LOX8RdhvjHz9GKnVmmJdQwUEY0LOV0N7i', 'jerry', NULL, 'customer', 'active', '2026-06-19 01:56:49', NULL, '2026-06-19 01:56:56', NULL, 0),
('8c7a1324-d5d3-4bb4-8bd6-727de3f3a626', 'tahiro34@tmailbox.site', '$2y$10$X.3aglb21KNSoDeEOQmX6.n2bnWKqiYfH.m3gX8o5mGnhjR6h2GGy', 'jerryrr', NULL, 'admin', 'active', '2026-06-19 04:58:26', NULL, '2026-06-19 06:58:59', NULL, 0);

-- --------------------------------------------------------

--
-- 替換檢視表以便查看 `v_cart_items`
-- (請參考以下實際畫面)
--
CREATE TABLE `v_cart_items` (
`cart_item_id` varchar(36)
,`cart_id` varchar(36)
,`product_id` varchar(36)
,`quantity` int(11)
,`saved_for_later` int(11)
,`name` varchar(255)
,`base_price` double
,`status` varchar(255)
,`stock_quantity` int(11)
,`image_url` varchar(255)
,`line_total` double
);

-- --------------------------------------------------------

--
-- 替換檢視表以便查看 `v_product_details`
-- (請參考以下實際畫面)
--
CREATE TABLE `v_product_details` (
`product_id` varchar(36)
,`category_id` varchar(36)
,`name` varchar(255)
,`slug` varchar(255)
,`description` varchar(255)
,`base_price` double
,`status` varchar(255)
,`created_at` timestamp
,`category_name` varchar(255)
,`category_slug` varchar(255)
,`primary_image_url` varchar(255)
,`average_rating` decimal(14,4)
,`total_reviews` bigint(21)
,`stock_quantity` int(11)
,`attributes_list` mediumtext
);

-- --------------------------------------------------------

--
-- 替換檢視表以便查看 `v_product_list`
-- (請參考以下實際畫面)
--
CREATE TABLE `v_product_list` (
`product_id` varchar(36)
,`category_id` varchar(36)
,`name` varchar(255)
,`slug` varchar(255)
,`base_price` double
,`status` varchar(255)
,`created_at` timestamp
,`category_name` varchar(255)
,`primary_image_url` varchar(255)
,`average_rating` decimal(14,4)
,`total_reviews` bigint(21)
,`stock_quantity` int(11)
);

-- --------------------------------------------------------

--
-- 替換檢視表以便查看 `v_user_profiles`
-- (請參考以下實際畫面)
--
CREATE TABLE `v_user_profiles` (
`user_id` varchar(36)
,`email` varchar(255)
,`full_name` varchar(255)
,`phone` varchar(255)
,`role` varchar(255)
,`status` varchar(255)
,`created_at` timestamp
,`address_id` varchar(36)
,`address_label` varchar(255)
,`street` varchar(255)
,`city` varchar(255)
,`country` varchar(255)
,`postal_code` varchar(255)
);

-- --------------------------------------------------------

--
-- 檢視表結構 `v_cart_items`
--
DROP TABLE IF EXISTS `v_cart_items`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_cart_items`  AS SELECT `ci`.`cart_item_id` AS `cart_item_id`, `ci`.`cart_id` AS `cart_id`, `ci`.`product_id` AS `product_id`, `ci`.`quantity` AS `quantity`, `ci`.`saved_for_later` AS `saved_for_later`, `p`.`name` AS `name`, `p`.`base_price` AS `base_price`, `p`.`status` AS `status`, coalesce(`i`.`quantity`,0) AS `stock_quantity`, `pi`.`url` AS `image_url`, `ci`.`quantity`* `p`.`base_price` AS `line_total` FROM (((`cart_items` `ci` join `products` `p` on(`ci`.`product_id` = `p`.`product_id`)) left join `inventory` `i` on(`p`.`product_id` = `i`.`product_id`)) left join `product_images` `pi` on(`p`.`product_id` = `pi`.`product_id` and `pi`.`is_primary` = 1)) ;

-- --------------------------------------------------------

--
-- 檢視表結構 `v_product_details`
--
DROP TABLE IF EXISTS `v_product_details`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_product_details`  AS SELECT `p`.`product_id` AS `product_id`, `p`.`category_id` AS `category_id`, `p`.`name` AS `name`, `p`.`slug` AS `slug`, `p`.`description` AS `description`, `p`.`base_price` AS `base_price`, `p`.`status` AS `status`, `p`.`created_at` AS `created_at`, `c`.`name` AS `category_name`, `c`.`slug` AS `category_slug`, (select `pi`.`url` from `product_images` `pi` where `pi`.`product_id` = `p`.`product_id` and `pi`.`is_primary` = 1 order by `pi`.`sort_order`,`pi`.`product_image_id` limit 1) AS `primary_image_url`, coalesce((select avg(`r`.`rating`) from `reviews` `r` where `r`.`product_id` = `p`.`product_id` and `r`.`visible` = 1),0) AS `average_rating`, (select count(0) from `reviews` `r` where `r`.`product_id` = `p`.`product_id` and `r`.`visible` = 1) AS `total_reviews`, coalesce(`i`.`quantity`,0) AS `stock_quantity`, (select group_concat(concat(`pa`.`name`,': ',`pa`.`value`) order by `pa`.`name` ASC,`pa`.`product_attribute_id` ASC separator ' | ') from `product_attributes` `pa` where `pa`.`product_id` = `p`.`product_id`) AS `attributes_list` FROM ((`products` `p` left join `categories` `c` on(`p`.`category_id` = `c`.`category_id`)) left join `inventory` `i` on(`p`.`product_id` = `i`.`product_id`)) ;

-- --------------------------------------------------------

--
-- 檢視表結構 `v_product_list`
--
DROP TABLE IF EXISTS `v_product_list`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_product_list`  AS SELECT `p`.`product_id` AS `product_id`, `p`.`category_id` AS `category_id`, `p`.`name` AS `name`, `p`.`slug` AS `slug`, `p`.`base_price` AS `base_price`, `p`.`status` AS `status`, `p`.`created_at` AS `created_at`, `c`.`name` AS `category_name`, (select `pi`.`url` from `product_images` `pi` where `pi`.`product_id` = `p`.`product_id` and `pi`.`is_primary` = 1 order by `pi`.`sort_order`,`pi`.`product_image_id` limit 1) AS `primary_image_url`, coalesce((select avg(`r`.`rating`) from `reviews` `r` where `r`.`product_id` = `p`.`product_id` and `r`.`visible` = 1),0) AS `average_rating`, (select count(0) from `reviews` `r` where `r`.`product_id` = `p`.`product_id` and `r`.`visible` = 1) AS `total_reviews`, coalesce(`i`.`quantity`,0) AS `stock_quantity` FROM ((`products` `p` left join `categories` `c` on(`p`.`category_id` = `c`.`category_id`)) left join `inventory` `i` on(`p`.`product_id` = `i`.`product_id`)) ;

-- --------------------------------------------------------

--
-- 檢視表結構 `v_user_profiles`
--
DROP TABLE IF EXISTS `v_user_profiles`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_user_profiles`  AS SELECT `u`.`user_id` AS `user_id`, `u`.`email` AS `email`, `u`.`full_name` AS `full_name`, `u`.`phone` AS `phone`, `u`.`role` AS `role`, `u`.`status` AS `status`, `u`.`created_at` AS `created_at`, `a`.`address_id` AS `address_id`, `a`.`label` AS `address_label`, `a`.`street` AS `street`, `a`.`city` AS `city`, `a`.`country` AS `country`, `a`.`postal_code` AS `postal_code` FROM (`users` `u` left join `addresses` `a` on(`u`.`user_id` = `a`.`user_id` and `a`.`is_default` = 1)) ;

--
-- 已傾印資料表的索引
--

--
-- 資料表索引 `addresses`
--
ALTER TABLE `addresses`
  ADD PRIMARY KEY (`address_id`),
  ADD KEY `user_id` (`user_id`);

--
-- 資料表索引 `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`cart_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- 資料表索引 `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`cart_item_id`),
  ADD KEY `cart_id` (`cart_id`),
  ADD KEY `product_id` (`product_id`);

--
-- 資料表索引 `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `parent_id` (`parent_id`);

--
-- 資料表索引 `coupons`
--
ALTER TABLE `coupons`
  ADD PRIMARY KEY (`coupon_id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- 資料表索引 `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`inventory_id`),
  ADD UNIQUE KEY `product_id` (`product_id`);

--
-- 資料表索引 `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `address_id` (`address_id`),
  ADD KEY `coupon_id` (`coupon_id`);

--
-- 資料表索引 `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- 資料表索引 `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD UNIQUE KEY `transaction_id` (`transaction_id`),
  ADD KEY `order_id` (`order_id`);

--
-- 資料表索引 `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `category_id` (`category_id`);

--
-- 資料表索引 `product_attributes`
--
ALTER TABLE `product_attributes`
  ADD PRIMARY KEY (`product_attribute_id`),
  ADD KEY `product_id` (`product_id`);

--
-- 資料表索引 `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`product_image_id`),
  ADD KEY `product_id` (`product_id`);

--
-- 資料表索引 `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`review_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `order_item_id` (`order_item_id`),
  ADD KEY `moderated_by` (`moderated_by`);

--
-- 資料表索引 `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `updated_by` (`updated_by`);

--
-- 已傾印資料表的限制式
--

--
-- 資料表的限制式 `addresses`
--
ALTER TABLE `addresses`
  ADD CONSTRAINT `addresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- 資料表的限制式 `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `carts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- 資料表的限制式 `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `cart_items_ibfk_1` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`cart_id`),
  ADD CONSTRAINT `cart_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- 資料表的限制式 `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `categories_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`category_id`);

--
-- 資料表的限制式 `inventory`
--
ALTER TABLE `inventory`
  ADD CONSTRAINT `inventory_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- 資料表的限制式 `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`address_id`) REFERENCES `addresses` (`address_id`),
  ADD CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`coupon_id`);

--
-- 資料表的限制式 `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`),
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- 資料表的限制式 `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`);

--
-- 資料表的限制式 `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`);

--
-- 資料表的限制式 `product_attributes`
--
ALTER TABLE `product_attributes`
  ADD CONSTRAINT `product_attributes_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- 資料表的限制式 `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `product_images_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- 資料表的限制式 `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  ADD CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`),
  ADD CONSTRAINT `reviews_ibfk_4` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`order_item_id`),
  ADD CONSTRAINT `reviews_ibfk_5` FOREIGN KEY (`moderated_by`) REFERENCES `users` (`user_id`);

--
-- 資料表的限制式 `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `users` (`user_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
