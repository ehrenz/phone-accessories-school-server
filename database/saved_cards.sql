CREATE TABLE `saved_cards` (
  `card_id` varchar(36) NOT NULL,
  `user_id` varchar(36) NOT NULL,
  `card_token` varchar(255) NOT NULL,
  `card_brand` varchar(50) NOT NULL,
  `last_four` varchar(4) NOT NULL,
  `exp_date` varchar(5) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`card_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;