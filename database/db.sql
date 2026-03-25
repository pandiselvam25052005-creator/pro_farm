CREATE DATABASE farming_db;
USE farming_db;

CREATE TABLE `about_us` (
 `id` int(11) NOT NULL AUTO_INCREMENT,
 `title` varchar(255) NOT NULL,
 `description` text NOT NULL,
 `mission` text DEFAULT NULL,
 `vision` text DEFAULT NULL,
 `history` text DEFAULT NULL,
 `image` varchar(255) DEFAULT NULL,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
 PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
	CREATE TABLE `admin` (
 `id` int(11) NOT NULL AUTO_INCREMENT,
 `admin_id` varchar(50) NOT NULL,
 `dob` date NOT NULL,
 PRIMARY KEY (`id`),
 UNIQUE KEY `admin_id` (`admin_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
	CREATE TABLE `contact_info` (
 `id` int(11) NOT NULL AUTO_INCREMENT,
 `address` text DEFAULT NULL,
 `phone` varchar(50) DEFAULT NULL,
 `email` varchar(100) DEFAULT NULL,
 `working_hours` text DEFAULT NULL,
 `map_embed` text DEFAULT NULL,
 `facebook` varchar(255) DEFAULT NULL,
 `instagram` varchar(255) DEFAULT NULL,
 `twitter` varchar(255) DEFAULT NULL,
 `whatsapp` varchar(20) DEFAULT NULL,
 `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
 PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
	CREATE TABLE `contact_messages` (
 `id` int(11) NOT NULL AUTO_INCREMENT,
 `name` varchar(100) NOT NULL,
 `email` varchar(100) NOT NULL,
 `phone` varchar(20) DEFAULT NULL,
 `subject` varchar(255) DEFAULT NULL,
 `message` text NOT NULL,
 `status` enum('New','Read','Replied','Closed') DEFAULT 'New',
 `replied_at` timestamp NULL DEFAULT NULL,
 `replied_by` int(11) DEFAULT NULL,
 `reply_message` text DEFAULT NULL,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`id`),
 KEY `replied_by` (`replied_by`),
 CONSTRAINT `contact_messages_ibfk_1` FOREIGN KEY (`replied_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
	CREATE TABLE `crop_production` (
 `crop_id` int(11) NOT NULL AUTO_INCREMENT,
 `crop_name` varchar(100) NOT NULL,
 `variety` varchar(100) DEFAULT NULL,
 `season` varchar(50) DEFAULT NULL,
 `area_acres` decimal(10,2) DEFAULT NULL,
 `expected_yield` decimal(10,2) DEFAULT NULL,
 `actual_yield` decimal(10,2) DEFAULT NULL,
 `planting_date` date DEFAULT NULL,
 `harvest_date` date DEFAULT NULL,
 `status` enum('planned','growing','harvested','failed') DEFAULT 'planned',
 `notes` text DEFAULT NULL,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
 PRIMARY KEY (`crop_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
	CREATE TABLE `customers` (
 `customer_id` int(11) NOT NULL AUTO_INCREMENT,
 `first_name` varchar(100) NOT NULL,
 `last_name` varchar(100) NOT NULL,
 `username` varchar(100) NOT NULL,
 `email` varchar(150) NOT NULL,
 `phone` varchar(20) NOT NULL,
 `gender` varchar(20) DEFAULT NULL,
 `dob` date DEFAULT NULL,
 `address` text DEFAULT NULL,
 `city` varchar(100) DEFAULT NULL,
 `state` varchar(100) DEFAULT NULL,
 `pincode` varchar(20) DEFAULT NULL,
 `password` varchar(255) NOT NULL,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`customer_id`),
 UNIQUE KEY `username` (`username`),
 UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

CREATE TABLE `delivery_verification` (
 `id` int(11) NOT NULL AUTO_INCREMENT,
 `order_id` int(11) NOT NULL,
 `order_type` varchar(20) DEFAULT 'farm',
 `verification_code` varchar(10) NOT NULL,
 `status` enum('pending','verified','completed') DEFAULT 'pending',
 `verified_by` int(11) DEFAULT NULL,
 `verified_at` datetime DEFAULT NULL,
 `created_at` datetime DEFAULT current_timestamp(),
 PRIMARY KEY (`id`),
 KEY `order_id` (`order_id`),
 KEY `verification_code` (`verification_code`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `farmers` (
 `farmer_id` int(11) NOT NULL AUTO_INCREMENT,
 `user_id` int(11) DEFAULT NULL,
 `farm_name` varchar(100) NOT NULL,
 `farm_location` text DEFAULT NULL,
 `farm_address` text DEFAULT NULL,
 `farm_city` varchar(100) DEFAULT NULL,
 `farm_state` varchar(100) DEFAULT NULL,
 `farm_pincode` varchar(10) DEFAULT NULL,
 `farm_phone` varchar(20) DEFAULT NULL,
 `email` varchar(255) DEFAULT NULL,
 `password` varchar(255) DEFAULT NULL,
 `farm_image` varchar(255) DEFAULT NULL,
 `farm_description` text DEFAULT NULL,
 `farm_size` decimal(10,2) DEFAULT NULL,
 `farm_size_unit` varchar(20) DEFAULT 'acres',
 `farming_type` varchar(50) DEFAULT NULL,
 `experience_years` int(11) DEFAULT NULL,
 `certification` varchar(255) DEFAULT NULL,
 `profile_image` varchar(255) DEFAULT NULL,
 `bank_account_no` varchar(50) DEFAULT NULL,
 `bank_name` varchar(100) DEFAULT NULL,
 `ifsc_code` varchar(20) DEFAULT NULL,
 `is_verified` tinyint(4) DEFAULT 0,
 `verification_document` varchar(255) DEFAULT NULL,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
 `username` varchar(50) DEFAULT NULL,
 `rejection_reason` text DEFAULT NULL,
 `verified_at` timestamp NULL DEFAULT NULL,
 `reset_token` varchar(255) DEFAULT NULL,
 `reset_expires` datetime DEFAULT NULL,
 PRIMARY KEY (`farmer_id`),
 UNIQUE KEY `username` (`username`),
 CONSTRAINT `farmers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
	CREATE TABLE `farmer_admin_messages` (
 `id` int(11) NOT NULL AUTO_INCREMENT,
 `farmer_id` int(11) NOT NULL,
 `order_id` int(11) DEFAULT NULL,
 `product_id` int(11) DEFAULT NULL,
 `sender_type` enum('admin','farmer') NOT NULL DEFAULT 'farmer',
 `sender_name` varchar(255) DEFAULT NULL,
 `message` text NOT NULL,
 `status` enum('read','unread') DEFAULT 'unread',
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`id`),
 KEY `idx_farmer_id` (`farmer_id`),
 KEY `idx_order_id` (`order_id`),
 KEY `idx_sender_type` (`sender_type`),
 KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
	CREATE TABLE `farmer_delivery_boys` (
 `delivery_boy_id` int(11) NOT NULL AUTO_INCREMENT,
 `farmer_id` int(11) NOT NULL,
 `name` varchar(255) NOT NULL,
 `phone` varchar(20) NOT NULL,
 `email` varchar(255) DEFAULT NULL,
 `address` text DEFAULT NULL,
 `id_proof` varchar(255) DEFAULT NULL,
 `profile_image` varchar(255) DEFAULT NULL,
 `status` enum('active','inactive','busy') DEFAULT 'active',
 `assigned_areas` text DEFAULT NULL,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`delivery_boy_id`),
 KEY `farmer_id` (`farmer_id`),
 CONSTRAINT `farmer_delivery_boys_ibfk_1` FOREIGN KEY (`farmer_id`) REFERENCES `farmers` (`farmer_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
	CREATE TABLE `farmer_orders` (
 `order_id` int(11) NOT NULL AUTO_INCREMENT,
 `user_id` int(11) DEFAULT NULL,
 `farmer_id` int(11) NOT NULL,
 `order_number` varchar(50) NOT NULL,
 `customer_name` varchar(255) NOT NULL,
 `customer_email` varchar(255) DEFAULT NULL,
 `customer_phone` varchar(20) DEFAULT NULL,
 `customer_address` text DEFAULT NULL,
 `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
 `delivery_date` date DEFAULT NULL,
 `delivery_time_slot` varchar(50) DEFAULT NULL,
 `subtotal` decimal(10,2) NOT NULL,
 `tax_amount` decimal(10,2) DEFAULT 0.00,
 `delivery_charge` decimal(10,2) DEFAULT 0.00,
 `discount_amount` decimal(10,2) DEFAULT 0.00,
 `total_amount` decimal(10,2) NOT NULL,
 `payment_method` enum('cash','card','online','bank_transfer') DEFAULT 'cash',
 `payment_status` enum('pending','paid','failed','refunded') DEFAULT 'pending',
 `order_status` enum('pending','confirmed','processing','ready_for_delivery','out_for_delivery','delivered','cancelled','returned') DEFAULT 'pending',
 `delivery_boy_id` int(11) DEFAULT NULL,
 `notes` text DEFAULT NULL,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
 PRIMARY KEY (`order_id`),
 UNIQUE KEY `order_number` (`order_number`),
 KEY `farmer_id` (`farmer_id`),
 CONSTRAINT `farmer_orders_ibfk_1` FOREIGN KEY (`farmer_id`) REFERENCES `farmers` (`farmer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
	CREATE TABLE `farmer_order_items` (
 `order_item_id` int(11) NOT NULL AUTO_INCREMENT,
 `order_id` int(11) NOT NULL,
 `product_id` int(11) NOT NULL,
 `farmer_id` int(11) NOT NULL,
 `quantity` decimal(10,2) NOT NULL,
 `unit_price` decimal(10,2) NOT NULL,
 `total_price` decimal(10,2) NOT NULL,
 `product_name` varchar(255) DEFAULT NULL,
 `product_details` text DEFAULT NULL,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`order_item_id`),
 KEY `order_id` (`order_id`),
 KEY `product_id` (`product_id`),
 KEY `farmer_id` (`farmer_id`),
 CONSTRAINT `farmer_order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `farmer_orders` (`order_id`) ON DELETE CASCADE,
 CONSTRAINT `farmer_order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `farmer_products` (`product_id`),
 CONSTRAINT `farmer_order_items_ibfk_3` FOREIGN KEY (`farmer_id`) REFERENCES `farmers` (`farmer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `farmer_products` (
 `product_id` int(11) NOT NULL AUTO_INCREMENT,
 `farmer_id` int(11) NOT NULL,
 `product_name` varchar(255) NOT NULL,
 `category` varchar(100) DEFAULT NULL,
 `sub_category` varchar(100) DEFAULT NULL,
 `description` text DEFAULT NULL,
 `price` decimal(10,2) NOT NULL,
 `quantity_available` decimal(10,2) NOT NULL,
 `quantity_unit` varchar(50) DEFAULT NULL,
 `min_order_quantity` decimal(10,2) DEFAULT NULL,
 `is_organic` tinyint(1) DEFAULT 0,
 `harvest_date` date DEFAULT NULL,
 `expiry_date` date DEFAULT NULL,
 `product_images` text DEFAULT NULL,
 `status` enum('available','out_of_stock','discontinued') DEFAULT 'available',
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
 `avg_rating` decimal(3,2) DEFAULT 0.00,
 `total_reviews` int(11) DEFAULT 0,
 PRIMARY KEY (`product_id`),
 KEY `farmer_id` (`farmer_id`),
 CONSTRAINT `farmer_products_ibfk_1` FOREIGN KEY (`farmer_id`) REFERENCES `farmers` (`farmer_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `farmer_product_reviews` (
 `review_id` int(11) NOT NULL AUTO_INCREMENT,
 `product_id` int(11) NOT NULL,
 `user_id` int(11) NOT NULL,
 `rating` int(11) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
 `review_text` text DEFAULT NULL,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
 PRIMARY KEY (`review_id`),
 UNIQUE KEY `unique_user_product` (`user_id`,`product_id`),
 KEY `product_id` (`product_id`),
 CONSTRAINT `farmer_product_reviews_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `farmer_products` (`product_id`) ON DELETE CASCADE,
 CONSTRAINT `farmer_product_reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `farmer_product_review_replies` (
 `reply_id` int(11) NOT NULL AUTO_INCREMENT,
 `review_id` int(11) NOT NULL,
 `user_id` int(11) NOT NULL,
 `reply_text` text NOT NULL,
 `user_type` enum('customer','admin','farmer') DEFAULT 'customer',
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`reply_id`),
 KEY `idx_review` (`review_id`),
 CONSTRAINT `farmer_product_review_replies_ibfk_1` FOREIGN KEY (`review_id`) REFERENCES `farmer_product_reviews` (`review_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `farmer_reviews` (
 `review_id` int(11) NOT NULL AUTO_INCREMENT,
 `farmer_id` int(11) NOT NULL,
 `order_id` int(11) DEFAULT NULL,
 `customer_name` varchar(255) DEFAULT NULL,
 `rating` int(11) DEFAULT NULL CHECK (`rating` >= 1 and `rating` <= 5),
 `review_text` text DEFAULT NULL,
 `is_approved` tinyint(1) DEFAULT 0,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`review_id`),
 KEY `farmer_id` (`farmer_id`),
 KEY `order_id` (`order_id`),
 CONSTRAINT `farmer_reviews_ibfk_1` FOREIGN KEY (`farmer_id`) REFERENCES `farmers` (`farmer_id`) ON DELETE CASCADE,
 CONSTRAINT `farmer_reviews_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `farmer_orders` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `farm_products` (
 `product_id` int(11) NOT NULL AUTO_INCREMENT,
 `product_name` varchar(100) NOT NULL,
 `product_img` varchar(255) DEFAULT NULL,
 `category` enum('Seeds','Fertilizer','Pesticide','Equipment','Harvest','Fresh Vegetables','Fresh Fruits','Rice & Grains','Pulses & Lentils','Spices','Dairy Products','Eggs & Poultry','Cooking Oils','Organic Products','Honey','Live Stocks','Other') NOT NULL,
 `description` text DEFAULT NULL,
 `quantity` int(11) NOT NULL DEFAULT 0,
 `unit` enum('kg','g','litre','ml','pcs','bags') NOT NULL,
 `harvest_date` date DEFAULT NULL,
 `price` decimal(10,2) NOT NULL,
 `supplier_name` varchar(100) DEFAULT NULL,
 `supplier_contact` varchar(20) DEFAULT NULL,
 `manufacture_date` date DEFAULT NULL,
 `expiry_date` date DEFAULT NULL,
 `quality_grade` enum('A','B','C') DEFAULT 'A',
 `status` enum('Available','Low Stock','Out of Stock') DEFAULT 'Available',
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
 `farmer_id` int(11) DEFAULT NULL,
 `avg_rating` decimal(3,2) DEFAULT 0.00,
 `total_reviews` int(11) DEFAULT 0,
 PRIMARY KEY (`product_id`),
 KEY `farmer_id` (`farmer_id`),
 CONSTRAINT `farm_products_ibfk_1` FOREIGN KEY (`farmer_id`) REFERENCES `farmers` (`farmer_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `fish_farming` (
 `pond_id` int(11) NOT NULL AUTO_INCREMENT,
 `pond_name` varchar(100) NOT NULL,
 `fish_type` varchar(100) DEFAULT NULL,
 `area_sqft` decimal(10,2) DEFAULT NULL,
 `water_depth` decimal(5,2) DEFAULT NULL,
 `fish_count` int(11) DEFAULT 0,
 `feed_type` varchar(100) DEFAULT NULL,
 `feed_quantity` decimal(10,2) DEFAULT NULL,
 `water_quality` varchar(50) DEFAULT NULL,
 `last_cleaning` date DEFAULT NULL,
 `next_cleaning` date DEFAULT NULL,
 `status` enum('active','maintenance','inactive') DEFAULT 'active',
 `notes` text DEFAULT NULL,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
 PRIMARY KEY (`pond_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `livestock_management` (
 `livestock_id` int(11) NOT NULL AUTO_INCREMENT,
 `animal_type` varchar(50) NOT NULL,
 `breed` varchar(100) DEFAULT NULL,
 `count` int(11) DEFAULT 0,
 `healthy_count` int(11) DEFAULT 0,
 `sick_count` int(11) DEFAULT 0,
 `feed_consumption` decimal(10,2) DEFAULT NULL,
 `milk_production` decimal(10,2) DEFAULT NULL,
 `egg_production` int(11) DEFAULT NULL,
 `vaccination_date` date DEFAULT NULL,
 `next_vaccination` date DEFAULT NULL,
 `status` enum('active','quarantine','inactive') DEFAULT 'active',
 `notes` text DEFAULT NULL,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
 PRIMARY KEY (`livestock_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `market_news` (
 `news_id` int(11) NOT NULL AUTO_INCREMENT,
 `title` varchar(255) NOT NULL,
 `content` text NOT NULL,
 `category` enum('Market News','Price Update','Government Scheme','Weather Alert','Farming Tips') DEFAULT 'Market News',
 `image` varchar(255) DEFAULT NULL,
 `source` varchar(255) DEFAULT NULL,
 `author` varchar(100) DEFAULT NULL,
 `views` int(11) DEFAULT 0,
 `status` enum('published','draft','archived') DEFAULT 'published',
 `is_featured` tinyint(1) DEFAULT 0,
 `published_date` datetime DEFAULT NULL,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
 PRIMARY KEY (`news_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `market_prices` (
 `price_id` int(11) NOT NULL AUTO_INCREMENT,
 `commodity` varchar(100) NOT NULL,
 `category` varchar(50) NOT NULL,
 `variety` varchar(100) DEFAULT NULL,
 `min_price` decimal(10,2) NOT NULL,
 `max_price` decimal(10,2) NOT NULL,
 `modal_price` decimal(10,2) NOT NULL,
 `unit` varchar(20) DEFAULT 'kg',
 `market_name` varchar(100) DEFAULT NULL,
 `district` varchar(100) DEFAULT NULL,
 `state` varchar(100) DEFAULT NULL,
 `price_date` date NOT NULL,
 `trend` enum('up','down','stable') DEFAULT 'stable',
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
 PRIMARY KEY (`price_id`),
 KEY `idx_commodity` (`commodity`),
 KEY `idx_price_date` (`price_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci


	CREATE TABLE `notifications` (
 `notification_id` int(11) NOT NULL AUTO_INCREMENT,
 `user_id` int(11) NOT NULL,
 `title` varchar(255) NOT NULL,
 `message` text NOT NULL,
 `type` enum('order','promotion','alert','info') DEFAULT 'info',
 `is_read` tinyint(1) DEFAULT 0,
 `created_at` datetime DEFAULT current_timestamp(),
 PRIMARY KEY (`notification_id`),
 KEY `user_id` (`user_id`),
 CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci


	CREATE TABLE `orders` (
 `order_id` int(11) NOT NULL AUTO_INCREMENT,
 `order_number` varchar(50) NOT NULL,
 `customer_name` varchar(100) DEFAULT NULL,
 `customer_phone` varchar(15) DEFAULT NULL,
 `user_id` int(11) NOT NULL,
 `address_id` int(11) DEFAULT NULL,
 `total_amount` decimal(10,2) NOT NULL,
 `shipping_amount` decimal(10,2) DEFAULT 50.00,
 `tax_amount` decimal(10,2) DEFAULT 0.00,
 `discount_amount` decimal(10,2) DEFAULT 0.00,
 `grand_total` decimal(10,2) NOT NULL,
 `payment_method` enum('cod','card','upi','netbanking') DEFAULT 'cod',
 `payment_status` enum('pending','completed','failed','refunded') DEFAULT 'pending',
 `transaction_id` varchar(100) DEFAULT NULL,
 `order_status` enum('pending','confirmed','processing','shipped','delivered','cancelled') DEFAULT 'pending',
 `delivery_date` datetime DEFAULT NULL,
 `actual_delivery_date` datetime DEFAULT NULL,
 `order_date` datetime DEFAULT current_timestamp(),
 `shipping_address` text DEFAULT NULL,
 `tracking_number` varchar(100) DEFAULT NULL,
 `estimated_delivery` date DEFAULT NULL,
 `order_notes` text DEFAULT NULL,
 `created_at` datetime DEFAULT current_timestamp(),
 `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
 PRIMARY KEY (`order_id`),
 UNIQUE KEY `order_number` (`order_number`),
 KEY `user_id` (`user_id`),
 CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=106 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci


	CREATE TABLE `order_items` (
 `order_item_id` int(11) NOT NULL AUTO_INCREMENT,
 `order_id` int(11) NOT NULL,
 `product_id` int(11) DEFAULT NULL,
 `farmer_product_id` int(11) DEFAULT NULL,
 `farmer_id` int(11) DEFAULT NULL,
 `product_name` varchar(255) NOT NULL,
 `quantity` int(11) NOT NULL,
 `price` decimal(10,2) NOT NULL,
 `subtotal` decimal(10,2) NOT NULL,
 `product_type` varchar(20) NOT NULL DEFAULT 'farm' COMMENT 'farm or farmer',
 `created_at` datetime DEFAULT current_timestamp(),
 PRIMARY KEY (`order_item_id`),
 KEY `order_id` (`order_id`),
 KEY `product_id` (`product_id`),
 KEY `farmer_id` (`farmer_id`),
 CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
 CONSTRAINT `order_items_ibfk_3` FOREIGN KEY (`farmer_id`) REFERENCES `farmers` (`farmer_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=174 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

CREATE TABLE `product_reviews` (
 `review_id` int(11) NOT NULL AUTO_INCREMENT,
 `product_id` int(11) NOT NULL,
 `user_id` int(11) NOT NULL,
 `rating` int(11) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
 `review_text` text DEFAULT NULL,
 `is_verified_purchase` tinyint(1) DEFAULT 0,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
 PRIMARY KEY (`review_id`),
 UNIQUE KEY `unique_user_product` (`user_id`,`product_id`),
 KEY `product_id` (`product_id`),
 CONSTRAINT `product_reviews_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `farm_products` (`product_id`) ON DELETE CASCADE,
 CONSTRAINT `product_reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `product_review_replies` (
 `reply_id` int(11) NOT NULL AUTO_INCREMENT,
 `review_id` int(11) NOT NULL,
 `user_id` int(11) NOT NULL,
 `reply_text` text NOT NULL,
 `user_type` enum('customer','admin','seller') DEFAULT 'customer',
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`reply_id`),
 KEY `idx_review` (`review_id`),
 CONSTRAINT `product_review_replies_ibfk_1` FOREIGN KEY (`review_id`) REFERENCES `product_reviews` (`review_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `resource_recycling` (
 `recycling_id` int(11) NOT NULL AUTO_INCREMENT,
 `waste_type` varchar(100) NOT NULL,
 `source` varchar(100) DEFAULT NULL,
 `quantity_kg` decimal(10,2) DEFAULT NULL,
 `recycled_product` varchar(100) DEFAULT NULL,
 `recycled_quantity` decimal(10,2) DEFAULT NULL,
 `conversion_rate` decimal(5,2) DEFAULT NULL,
 `recycling_date` date DEFAULT NULL,
 `cost` decimal(10,2) DEFAULT NULL,
 `revenue` decimal(10,2) DEFAULT NULL,
 `status` enum('pending','processing','completed','failed') DEFAULT 'pending',
 `notes` text DEFAULT NULL,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
 PRIMARY KEY (`recycling_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `review_comments` (
 `comment_id` int(11) NOT NULL AUTO_INCREMENT,
 `review_id` int(11) NOT NULL,
 `user_id` int(11) NOT NULL,
 `comment_text` text NOT NULL,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
 PRIMARY KEY (`comment_id`),
 KEY `user_id` (`user_id`),
 KEY `idx_review` (`review_id`),
 CONSTRAINT `review_comments_ibfk_1` FOREIGN KEY (`review_id`) REFERENCES `farmer_product_reviews` (`review_id`) ON DELETE CASCADE,
 CONSTRAINT `review_comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `review_helpful` (
 `id` int(11) NOT NULL AUTO_INCREMENT,
 `review_id` int(11) NOT NULL,
 `user_id` int(11) NOT NULL,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`id`),
 UNIQUE KEY `unique_vote` (`review_id`,`user_id`),
 KEY `user_id` (`user_id`),
 CONSTRAINT `review_helpful_ibfk_1` FOREIGN KEY (`review_id`) REFERENCES `farmer_product_reviews` (`review_id`) ON DELETE CASCADE,
 CONSTRAINT `review_helpful_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `salary_payments` (
 `id` int(11) NOT NULL AUTO_INCREMENT,
 `worker_code` varchar(20) DEFAULT NULL,
 `worker_id` int(11) NOT NULL,
 `amount` decimal(10,2) NOT NULL,
 `month` varchar(20) NOT NULL,
 `year` int(11) NOT NULL,
 `paid_date` datetime DEFAULT current_timestamp(),
 PRIMARY KEY (`id`),
 CONSTRAINT `fk_salary_worker` FOREIGN KEY (`worker_code`) REFERENCES `workers` (`worker_code`),
 CONSTRAINT `salary_payments_ibfk_1` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`worker_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `system_metrics` (
 `metric_id` int(11) NOT NULL AUTO_INCREMENT,
 `metric_name` varchar(100) DEFAULT NULL,
 `metric_value` decimal(10,2) DEFAULT NULL,
 `metric_unit` varchar(50) DEFAULT NULL,
 `recorded_date` date DEFAULT NULL,
 `notes` text DEFAULT NULL,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`metric_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci


	CREATE TABLE `team_members` (
 `id` int(11) NOT NULL AUTO_INCREMENT,
 `name` varchar(100) NOT NULL,
 `position` varchar(100) NOT NULL,
 `bio` text DEFAULT NULL,
 `image` varchar(255) DEFAULT NULL,
 `facebook` varchar(255) DEFAULT NULL,
 `instagram` varchar(255) DEFAULT NULL,
 `linkedin` varchar(255) DEFAULT NULL,
 `display_order` int(11) DEFAULT 0,
 `status` enum('Active','Inactive') DEFAULT 'Active',
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `users` (
 `user_id` int(11) NOT NULL AUTO_INCREMENT,
 `username` varchar(50) NOT NULL,
 `email` varchar(100) NOT NULL,
 `password` varchar(255) NOT NULL,
 `reset_token` varchar(255) DEFAULT NULL,
 `reset_expiry` datetime DEFAULT NULL,
 `full_name` varchar(100) NOT NULL,
 `phone` varchar(20) DEFAULT NULL,
 `address_line1` text DEFAULT NULL,
 `address_line2` text DEFAULT NULL,
 `landmark` varchar(255) DEFAULT NULL,
 `city` varchar(100) DEFAULT NULL,
 `state` varchar(100) DEFAULT NULL,
 `pincode` varchar(10) DEFAULT NULL,
 `address_type` enum('home','work','other') DEFAULT 'home',
 `created_at` datetime DEFAULT current_timestamp(),
 `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
 PRIMARY KEY (`user_id`),
 UNIQUE KEY `username` (`username`),
 UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `user_addresses` (
 `address_id` int(11) NOT NULL AUTO_INCREMENT,
 `user_id` int(11) NOT NULL,
 `address_type` enum('home','work','other') DEFAULT 'home',
 `full_name` varchar(100) NOT NULL,
 `phone` varchar(20) NOT NULL,
 `address_line1` text NOT NULL,
 `address_line2` text DEFAULT NULL,
 `landmark` varchar(255) DEFAULT NULL,
 `city` varchar(100) NOT NULL,
 `state` varchar(100) NOT NULL,
 `pincode` varchar(10) NOT NULL,
 `is_default` tinyint(1) DEFAULT 0,
 `created_at` datetime DEFAULT current_timestamp(),
 `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
 PRIMARY KEY (`address_id`),
 KEY `user_id` (`user_id`),
 CONSTRAINT `user_addresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci


	CREATE TABLE `wishlist` (
 `wishlist_id` int(11) NOT NULL AUTO_INCREMENT,
 `user_id` int(11) NOT NULL,
 `product_id` int(11) NOT NULL,
 `product_type` enum('farm','farmer') NOT NULL DEFAULT 'farm',
 `created_at` datetime DEFAULT current_timestamp(),
 PRIMARY KEY (`wishlist_id`),
 UNIQUE KEY `unique_wishlist` (`user_id`,`product_id`,`product_type`),
 KEY `idx_user` (`user_id`),
 KEY `idx_product` (`product_id`,`product_type`)
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci


	CREATE TABLE `wishlist_old` (
 `wishlist_id` int(11) NOT NULL AUTO_INCREMENT,
 `user_id` int(11) NOT NULL,
 `product_id` int(11) NOT NULL,
 `created_at` datetime DEFAULT current_timestamp(),
 PRIMARY KEY (`wishlist_id`),
 UNIQUE KEY `unique_wishlist` (`user_id`,`product_id`),
 UNIQUE KEY `user_product_unique` (`user_id`,`product_id`),
 KEY `product_id` (`product_id`),
 CONSTRAINT `wishlist_old_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
 CONSTRAINT `wishlist_old_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `farm_products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=404 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci


CREATE TABLE `workers` (
 `worker_id` int(11) NOT NULL AUTO_INCREMENT,
 `worker_code` varchar(20) DEFAULT NULL,
 `name` varchar(100) DEFAULT NULL,
 `designation` varchar(100) DEFAULT NULL,
 `age` int(11) DEFAULT NULL,
 `dob` date DEFAULT NULL,
 `mobile` varchar(15) DEFAULT NULL,
 `email` varchar(100) DEFAULT NULL,
 `address` text DEFAULT NULL,
 `account_number` varchar(30) DEFAULT NULL,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 `is_active` tinyint(4) DEFAULT 1,
 PRIMARY KEY (`worker_id`) USING BTREE,
 UNIQUE KEY `worker_code` (`worker_code`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `worker_notifications` (
 `id` int(11) NOT NULL AUTO_INCREMENT,
 `worker_id` int(11) NOT NULL,
 `notification_type` varchar(50) DEFAULT NULL,
 `title` varchar(255) DEFAULT NULL,
 `message` text DEFAULT NULL,
 `is_read` tinyint(4) DEFAULT 0,
 `created_at` datetime DEFAULT current_timestamp(),
 PRIMARY KEY (`id`),
 KEY `worker_id` (`worker_id`),
 KEY `is_read` (`is_read`),
 CONSTRAINT `worker_notifications_ibfk_1` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`worker_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci

	CREATE TABLE `worker_shifts` (
 `shift_id` int(11) NOT NULL AUTO_INCREMENT,
 `worker_code` varchar(50) NOT NULL,
 `work_day` varchar(20) NOT NULL,
 `shift` varchar(20) NOT NULL,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`shift_id`),
 KEY `worker_code` (`worker_code`),
 CONSTRAINT `worker_shifts_ibfk_1` FOREIGN KEY (`worker_code`) REFERENCES `workers` (`worker_code`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci



CREATE TABLE `worker_tasks` (
 `id` int(11) NOT NULL AUTO_INCREMENT,
 `worker_id` int(11) NOT NULL,
 `order_id` int(11) NOT NULL,
 `order_type` varchar(20) DEFAULT 'farm',
 `task_type` enum('delivery','pickup','processing') DEFAULT 'delivery',
 `status` enum('assigned','accepted','in_progress','completed','cancelled') DEFAULT 'assigned',
 `priority` varchar(20) DEFAULT 'medium',
 `priority_level` varchar(20) DEFAULT 'medium',
 `assigned_at` datetime DEFAULT current_timestamp(),
 `accepted_at` datetime DEFAULT NULL,
 `started_at` datetime DEFAULT NULL,
 `completed_at` datetime DEFAULT NULL,
 `notes` text DEFAULT NULL,
 PRIMARY KEY (`id`),
 KEY `worker_id` (`worker_id`),
 KEY `order_id` (`order_id`),
 KEY `status` (`status`),
 CONSTRAINT `worker_tasks_ibfk_1` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`worker_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
Open new phpMyAdmin window

CREATE TABLE IF NOT EXISTS `system_settings` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `setting_key` varchar(100) NOT NULL,
    `setting_value` text,
    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;