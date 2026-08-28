-- =========================================================
-- LAKSHAN KART DATABASE SCHEMA & INITIAL SEED DATA
-- Version: 1.0.0
-- Core PHP 8+ / MySQL / PDO
-- =========================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+05:30";
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `lakshan_kart` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `lakshan_kart`;

-- --------------------------------------------------------
-- Table: admins
-- --------------------------------------------------------
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL UNIQUE,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('superadmin','manager','staff') NOT NULL DEFAULT 'superadmin',
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert Default Admin: admin@lakshankart.com / admin123
INSERT INTO `admins` (`id`, `name`, `email`, `password_hash`, `role`, `status`) VALUES
(1, 'Lakshan Administrator', 'admin@lakshankart.com', '$2y$10$RaIkvQqK56o/.m46oc1Kv.tg3vK7HUam/b8f/NAlC2MRwLCImD4NS', 'superadmin', 1);

-- --------------------------------------------------------
-- Table: users (Customers)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL UNIQUE,
  `phone` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `reset_token` varchar(100) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_email` (`email`),
  KEY `idx_user_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample Customer: customer@lakshankart.com / customer123
INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password_hash`, `status`) VALUES
(1, 'Priya Raman', 'customer@lakshankart.com', '9876543210', '$2y$10$QNsLeK3S1.6Jj3tQ50iDc.byKjscQilgA.Ri35I.S.Esjksb6Vsri', 1);

-- --------------------------------------------------------
-- Table: addresses
-- --------------------------------------------------------
DROP TABLE IF EXISTS `addresses`;
CREATE TABLE `addresses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address_line1` varchar(255) NOT NULL,
  `address_line2` varchar(255) DEFAULT NULL,
  `city` varchar(100) NOT NULL,
  `state` varchar(100) NOT NULL,
  `pincode` varchar(20) NOT NULL,
  `type` enum('Home','Work','Other') NOT NULL DEFAULT 'Home',
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_address_user` (`user_id`),
  CONSTRAINT `fk_address_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `addresses` (`id`, `user_id`, `name`, `phone`, `address_line1`, `address_line2`, `city`, `state`, `pincode`, `type`, `is_default`) VALUES
(1, 1, 'Priya Raman', '9876543210', 'No 45, Gandhi Nagar, 2nd Main Road', 'Near Anna Park', 'Chennai', 'Tamil Nadu', '600028', 'Home', 1);

-- --------------------------------------------------------
-- Table: categories
-- --------------------------------------------------------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `slug` varchar(150) NOT NULL UNIQUE,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `display_order` int(11) NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_desc` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cat_slug` (`slug`),
  KEY `idx_cat_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `display_order`, `status`, `meta_title`, `meta_desc`) VALUES
(1, 'Plain Men\'s Polo T-Shirts', 'plain-mens-polo-t-shirts', 'Premium 100% combed cotton pique polo t-shirts crafted for supreme comfort, classic styling and durability.', 'category_polo.jpg', 1, 1, 'Men\'s Polo T-Shirts | Lakshan Kart', 'Buy 100% pure combed cotton plain polo t-shirts for men at Lakshan Kart.'),
(2, 'Kids Wear', 'kids-wear', 'Vibrant, skin-friendly, comfortable apparel collections tailored for playful boys and girls.', 'category_kids.jpg', 2, 1, 'Kids Wear Online Collection | Lakshan Kart', 'Shop comfortable, soft cotton kids wear for all ages.'),
(3, 'Girls Wear', 'girls-wear', 'Charming ethnic dresses, modern frocks, tops and co-ord sets designed with premium softness.', 'category_girls.jpg', 3, 1, 'Girls Fashion & Ethnic Wear | Lakshan Kart', 'Discover trending ethnic and casual wear for girls.'),
(4, 'Ladies Wear', 'ladies-wear', 'Elegant ethnic kurtis, festive wear, daily comfort sarees and fashionable co-ords for women.', 'category_ladies.jpg', 4, 1, 'Ladies Wear & Ethnic Outfits | Lakshan Kart', 'Premium women clothing collection from classic traditional to modern silhouettes.'),
(5, 'Inner Wear', 'inner-wear', 'Ultra-breathable, antibacterial combed cotton vests, briefs, trunks and everyday undergarments.', 'category_innerwear.jpg', 5, 1, 'Comfortable Inner Wear | Lakshan Kart', 'All-day comfort inner wear crafted with super combed cotton.'),
(6, 'Baby Wear', 'baby-wear', 'Feather-soft, chemical-free organic cotton rompers, jablas, mittens and newborn essentials.', 'category_baby.jpg', 6, 1, 'Organic Baby Wear & Newborn Essentials | Lakshan Kart', 'Gentle newborn baby apparel and gift combos.'),
(7, 'Coconut Oil', 'coconut-oil', '100% pure wood cold-pressed (Marachekku) virgin coconut oil for cooking, hair and body care.', 'category_coconutoil.jpg', 7, 1, 'Pure Cold Pressed Coconut Oil | Lakshan Kart', 'Traditional Marachekku cold pressed coconut oil with natural aroma and nutrients.'),
(8, 'Other Oils', 'other-oils', 'Traditional wood-pressed groundnut oil, sesame gingelly oil, and premium culinary wellness oils.', 'category_oils.jpg', 8, 1, 'Cold Pressed Traditional Oils | Lakshan Kart', 'Pure cold pressed groundnut, sesame, and mustard oils for healthy living.'),
(9, 'Cakes', 'cakes', 'Freshly baked artisanal cakes, custom photo cakes, eggless celebration cakes and gourmet pastries.', 'category_cakes.jpg', 9, 1, 'Fresh Designer Cakes & Pastries | Lakshan Kart', 'Order customized birthday and anniversary cakes online with prompt delivery.');

-- --------------------------------------------------------
-- Table: products
-- --------------------------------------------------------
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL UNIQUE,
  `sku` varchar(100) NOT NULL UNIQUE,
  `brand` varchar(100) DEFAULT 'Lakshan Kart',
  `short_description` text DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `regular_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `sale_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `cost_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `low_stock_threshold` int(11) NOT NULL DEFAULT 5,
  `product_type` enum('clothing','oil','cake','standard') NOT NULL DEFAULT 'clothing',
  `weight_volume` varchar(50) DEFAULT NULL,
  `tags` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `is_bestseller` tinyint(1) NOT NULL DEFAULT 0,
  `is_new_arrival` tinyint(1) NOT NULL DEFAULT 0,
  `is_trending` tinyint(1) NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_desc` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_prod_category` (`category_id`),
  KEY `idx_prod_sku` (`sku`),
  KEY `idx_prod_slug` (`slug`),
  KEY `idx_prod_status` (`status`),
  CONSTRAINT `fk_prod_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert Seed Products
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `sku`, `brand`, `short_description`, `description`, `regular_price`, `sale_price`, `cost_price`, `stock_quantity`, `low_stock_threshold`, `product_type`, `weight_volume`, `tags`, `is_featured`, `is_bestseller`, `is_new_arrival`, `is_trending`, `status`) VALUES
(1, 1, 'Royal Navy Classic Pique Polo T-Shirt', 'royal-navy-classic-pique-polo-t-shirt', 'LK-POLO-NAV-01', 'Lakshan Kart', '100% Super Combed Pique Cotton 220 GSM Polo with ribbed collar and reinforced side slits.', '<p>Elevate your everyday wardrobe with our quintessential Plain Men\'s Polo T-Shirt in deep Royal Navy. Meticulously knitted from premium 220 GSM combed cotton pique, it delivers unmatched breathability, rich color retention, and a structured fit that stays sharp all day long.</p><ul><li>100% Super Combed Cotton Pique</li><li>Biowashed for ultra-soft hand feel</li><li>Pre-shrunk fabric</li><li>Durable 2-button placket with mother-of-pearl buttons</li></ul>', 899.00, 599.00, 320.00, 85, 10, 'clothing', '280g', 'polo, navy, cotton, mens t-shirt', 1, 1, 1, 1, 1),
(2, 1, 'Maroon Elegance Solid Cotton Polo', 'maroon-elegance-solid-cotton-polo', 'LK-POLO-MAR-02', 'Lakshan Kart', 'Rich Burgundy Maroon Polo crafted with premium combed cotton pique for modern gentlemen.', '<p>A classic colorway tailored for versatile semi-formal and weekend casual wear. Designed with twin-needle stitching and ribbed armbands.</p>', 949.00, 649.00, 340.00, 60, 8, 'clothing', '280g', 'polo, maroon, mens wear', 1, 0, 1, 1, 1),
(3, 1, 'Jet Black Signature Slim-Fit Polo', 'jet-black-signature-slim-fit-polo', 'LK-POLO-BLK-03', 'Lakshan Kart', 'Timeless Jet Black premium polo with ultra-refined texture and anti-fading color treatment.', '<p>Our bestselling Jet Black Polo is built to withstand repeated washing without losing its deep hue or tailored silhouette.</p>', 999.00, 699.00, 350.00, 110, 15, 'clothing', '280g', 'black polo, formal casual, polo', 1, 1, 0, 1, 1),
(4, 2, 'Boys Bright Sunshine Cotton Dungaree Set', 'boys-bright-sunshine-cotton-dungaree-set', 'LK-KIDS-DUNG-01', 'Lakshan Kart', 'Ultra-comfortable breathable yellow tee with soft denim dungaree for active boys (Ages 2-8Y).', '<p>Designed for nonstop play. Non-abrasive snaps, pure hypoallergenic cotton base tee, and flexible suspender straps.</p>', 1199.00, 799.00, 410.00, 35, 5, 'clothing', '320g', 'kids, boys, dungaree, cotton', 1, 1, 1, 0, 1),
(5, 3, 'Girls Floral Anarkali Festive Kurti & Pant', 'girls-floral-anarkali-festive-kurti-pant', 'LK-GIRLS-ANAR-01', 'Lakshan Kart', 'Soft mulmul cotton festive kurti set with golden gota lace accents and matching churidar.', '<p>Adorn your little princess in this lightweight festive outfit. Completely lined with pure cotton to ensure itch-free comfort during celebrations.</p>', 1499.00, 999.00, 520.00, 28, 4, 'clothing', '350g', 'girls ethnic, festival, kurti', 1, 0, 1, 1, 1),
(6, 4, 'Pure Chanderi Silk Blend Festive Anarkali Kurti', 'pure-chanderi-silk-blend-festive-anarkali-kurti', 'LK-LADIES-KURTI-01', 'Lakshan Kart', 'Graceful flared emerald green Chanderi kurti with exquisite zari yoke embroidery.', '<p>Step out in timeless ethnic splendor. Features lightweight lining, 3/4 sleeves, and flattering A-line silhouette perfect for poojas and festivities.</p>', 2299.00, 1499.00, 780.00, 42, 6, 'clothing', '450g', 'ladies wear, kurti, chanderi, green', 1, 1, 0, 1, 1),
(7, 5, 'Super Combed Cotton Ribbed Men\'s Vest (Pack of 3)', 'super-combed-cotton-ribbed-mens-vest-pack-of-3', 'LK-INNER-VEST-01', 'Lakshan Kart', '100% fine ribbed cotton sleeveless gym & undershirt vests with sweat-absorbing softness.', '<p>Reinforced neckline and armholes ensure zero sagging. Ultra-soft seams prevent chafing throughout your workday or workout.</p>', 599.00, 449.00, 210.00, 120, 20, 'clothing', '380g', 'innerwear, vest, pack of 3', 0, 1, 0, 0, 1),
(8, 6, 'Organic Cotton Newborn Unisex Romper (Pack of 2)', 'organic-cotton-newborn-unisex-romper-pack-of-2', 'LK-BABY-ROMP-01', 'Lakshan Kart', 'Certified GOTS organic cotton baby rompers with safe nickel-free snap buttons (0-12M).', '<p>Delicate care for your newborn. Breathable interlock knit, envelope neck for effortless dressing, and chemical-free botanical dyes.</p>', 899.00, 599.00, 280.00, 45, 8, 'clothing', '220g', 'baby wear, newborn, organic romper', 1, 1, 1, 1, 1),
(9, 7, 'Traditional Wood Cold-Pressed Virgin Coconut Oil (Marachekku)', 'traditional-wood-cold-pressed-virgin-coconut-oil', 'LK-OIL-COC-1L', 'Lakshan Kart', '100% Unrefined Wood Pressed Extra Virgin Coconut Oil extracted from sun-dried copras.', '<p>Authentic Marachekku cold pressed oil made at room temperature without chemicals or bleaches. Rich in Lauric acid, retains pure coconut aroma and high nutritional value for cooking, raw consumption, and hair & skin nourishment.</p>', 450.00, 360.00, 210.00, 150, 25, 'oil', '1000ml', 'coconut oil, cold pressed, marachekku, pure', 1, 1, 1, 1, 1),
(10, 8, 'Cold-Pressed Pure Sesame (Gingelly) Oil', 'cold-pressed-pure-sesame-gingelly-oil', 'LK-OIL-SES-1L', 'Lakshan Kart', 'Traditional Chekku sesame oil infused with palm jaggery for authentic South Indian flavor.', '<p>High-grade black sesame seeds crushed in wood press with natural palm jaggery to produce rich, aromatic gingelly oil packed with natural antioxidants.</p>', 480.00, 395.00, 230.00, 95, 15, 'oil', '1000ml', 'sesame oil, gingelly, chekku oil', 1, 0, 0, 1, 1),
(11, 9, 'Classic Belgian Chocolate Truffle Celebration Cake', 'classic-belgian-chocolate-truffle-celebration-cake', 'LK-CAKE-TRUF-1KG', 'Lakshan Kart', 'Rich dark chocolate sponge layered with 55% Belgian chocolate ganache and chocolate curls.', '<p>Freshly baked upon order. Decadent layers of moist Dutch-processed chocolate cake with silky smooth chocolate truffle cream. Available in Eggless and Regular variants.</p>', 850.00, 699.00, 340.00, 50, 5, 'cake', '1 kg', 'cake, chocolate truffle, birthday cake', 1, 1, 1, 1, 1),
(12, 9, 'Fresh Strawberry Gateau & Cream Cake', 'fresh-strawberry-gateau-cream-cake', 'LK-CAKE-STR-1KG', 'Lakshan Kart', 'Light vanilla sponge infused with fresh Mahabaleshwar strawberry compote and whipped cream.', '<p>A refreshingly fruity delight for special celebrations. Made with pure dairy whipping cream and real strawberry chunks.</p>', 799.00, 649.00, 310.00, 40, 5, 'cake', '1 kg', 'strawberry cake, celebration cake, fresh cream', 0, 1, 1, 0, 1);

-- --------------------------------------------------------
-- Table: product_images
-- --------------------------------------------------------
DROP TABLE IF EXISTS `product_images`;
CREATE TABLE `product_images` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `display_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_img_product` (`product_id`),
  CONSTRAINT `fk_img_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `product_images` (`id`, `product_id`, `image_path`, `is_primary`, `display_order`) VALUES
(1, 1, 'prod_polo_navy_1.jpg', 1, 0),
(2, 1, 'prod_polo_navy_2.jpg', 0, 1),
(3, 2, 'prod_polo_maroon_1.jpg', 1, 0),
(4, 3, 'prod_polo_black_1.jpg', 1, 0),
(5, 4, 'prod_kids_dungaree_1.jpg', 1, 0),
(6, 5, 'prod_girls_anarkali_1.jpg', 1, 0),
(7, 6, 'prod_ladies_kurti_1.jpg', 1, 0),
(8, 7, 'prod_inner_vest_1.jpg', 1, 0),
(9, 8, 'prod_baby_romper_1.jpg', 1, 0),
(10, 9, 'prod_oil_coconut_1.jpg', 1, 0),
(11, 10, 'prod_oil_sesame_1.jpg', 1, 0),
(12, 11, 'prod_cake_truffle_1.jpg', 1, 0),
(13, 12, 'prod_cake_strawberry_1.jpg', 1, 0);

-- --------------------------------------------------------
-- Table: product_variants
-- --------------------------------------------------------
DROP TABLE IF EXISTS `product_variants`;
CREATE TABLE `product_variants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `variant_type` enum('size','color','volume','weight','flavor') NOT NULL DEFAULT 'size',
  `variant_name` varchar(100) NOT NULL,
  `variant_value` varchar(100) NOT NULL,
  `sku` varchar(100) DEFAULT NULL,
  `price_modifier` decimal(10,2) NOT NULL DEFAULT 0.00,
  `sale_price` decimal(10,2) DEFAULT NULL,
  `stock_quantity` int(11) NOT NULL DEFAULT 10,
  `image_path` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_var_product` (`product_id`),
  CONSTRAINT `fk_var_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Variants for Men's Polo (Sizes)
INSERT INTO `product_variants` (`product_id`, `variant_type`, `variant_name`, `variant_value`, `sku`, `price_modifier`, `sale_price`, `stock_quantity`) VALUES
(1, 'size', 'Size', 'S', 'LK-POLO-NAV-S', 0.00, 599.00, 20),
(1, 'size', 'Size', 'M', 'LK-POLO-NAV-M', 0.00, 599.00, 25),
(1, 'size', 'Size', 'L', 'LK-POLO-NAV-L', 0.00, 599.00, 20),
(1, 'size', 'Size', 'XL', 'LK-POLO-NAV-XL', 0.00, 599.00, 15),
(1, 'size', 'Size', 'XXL', 'LK-POLO-NAV-XXL', 50.00, 649.00, 5),
(2, 'size', 'Size', 'M', 'LK-POLO-MAR-M', 0.00, 649.00, 20),
(2, 'size', 'Size', 'L', 'LK-POLO-MAR-L', 0.00, 649.00, 25),
(2, 'size', 'Size', 'XL', 'LK-POLO-MAR-XL', 0.00, 649.00, 15),
(3, 'size', 'Size', 'S', 'LK-POLO-BLK-S', 0.00, 699.00, 30),
(3, 'size', 'Size', 'M', 'LK-POLO-BLK-M', 0.00, 699.00, 35),
(3, 'size', 'Size', 'L', 'LK-POLO-BLK-L', 0.00, 699.00, 30),
(3, 'size', 'Size', 'XL', 'LK-POLO-BLK-XL', 0.00, 699.00, 15);

-- Variants for Oils (Volume)
INSERT INTO `product_variants` (`product_id`, `variant_type`, `variant_name`, `variant_value`, `sku`, `price_modifier`, `sale_price`, `stock_quantity`) VALUES
(9, 'volume', 'Volume', '500ml', 'LK-OIL-COC-500ML', -170.00, 190.00, 60),
(9, 'volume', 'Volume', '1 Litre', 'LK-OIL-COC-1L', 0.00, 360.00, 60),
(9, 'volume', 'Volume', '2 Litre', 'LK-OIL-COC-2L', 340.00, 700.00, 30),
(10, 'volume', 'Volume', '500ml', 'LK-OIL-SES-500ML', -185.00, 210.00, 45),
(10, 'volume', 'Volume', '1 Litre', 'LK-OIL-SES-1L', 0.00, 395.00, 50);

-- Variants for Cakes (Weight / Eggless)
INSERT INTO `product_variants` (`product_id`, `variant_type`, `variant_name`, `variant_value`, `sku`, `price_modifier`, `sale_price`, `stock_quantity`) VALUES
(11, 'weight', 'Weight', '500g (Eggless)', 'LK-CAKE-TRUF-500G-EGG', -300.00, 399.00, 25),
(11, 'weight', 'Weight', '1 Kg (Eggless)', 'LK-CAKE-TRUF-1KG-EGG', 0.00, 699.00, 25),
(11, 'weight', 'Weight', '2 Kg (Eggless)', 'LK-CAKE-TRUF-2KG-EGG', 650.00, 1349.00, 10),
(12, 'weight', 'Weight', '500g (Eggless)', 'LK-CAKE-STR-500G', -280.00, 369.00, 20),
(12, 'weight', 'Weight', '1 Kg (Eggless)', 'LK-CAKE-STR-1KG', 0.00, 649.00, 20);

-- --------------------------------------------------------
-- Table: cart & cart_items
-- --------------------------------------------------------
DROP TABLE IF EXISTS `cart`;
CREATE TABLE `cart` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `session_id` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cart_user` (`user_id`),
  KEY `idx_cart_session` (`session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cart_items`;
CREATE TABLE `cart_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cart_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `variant_id` int(11) DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `custom_data` text DEFAULT NULL, -- E.g. Cake message, delivery date/slot
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_cart_item_cart` (`cart_id`),
  KEY `fk_cart_item_prod` (`product_id`),
  CONSTRAINT `fk_cart_item_cart` FOREIGN KEY (`cart_id`) REFERENCES `cart` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_item_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: wishlist
-- --------------------------------------------------------
DROP TABLE IF EXISTS `wishlist`;
CREATE TABLE `wishlist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `session_id` varchar(100) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_product_wishlist` (`user_id`, `product_id`),
  KEY `idx_wishlist_session` (`session_id`),
  KEY `fk_wishlist_prod` (`product_id`),
  CONSTRAINT `fk_wishlist_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: coupons
-- --------------------------------------------------------
DROP TABLE IF EXISTS `coupons`;
CREATE TABLE `coupons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL UNIQUE,
  `discount_type` enum('percentage','fixed') NOT NULL DEFAULT 'percentage',
  `discount_value` decimal(10,2) NOT NULL DEFAULT 0.00,
  `min_order_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `max_discount` decimal(10,2) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `usage_limit` int(11) DEFAULT 1000,
  `per_customer_limit` int(11) DEFAULT 1,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_coupon_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `coupons` (`id`, `code`, `discount_type`, `discount_value`, `min_order_amount`, `max_discount`, `start_date`, `end_date`, `usage_limit`, `per_customer_limit`, `status`) VALUES
(1, 'LAKSHAN10', 'percentage', 10.00, 499.00, 200.00, '2026-01-01', '2027-12-31', 5000, 2, 1),
(2, 'FESTIVE150', 'fixed', 150.00, 1499.00, 150.00, '2026-01-01', '2027-12-31', 2000, 1, 1),
(3, 'WELCOME50', 'fixed', 50.00, 399.00, 50.00, '2026-01-01', '2027-12-31', 10000, 1, 1);

-- --------------------------------------------------------
-- Table: orders
-- --------------------------------------------------------
DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_number` varchar(50) NOT NULL UNIQUE,
  `user_id` int(11) DEFAULT NULL,
  `customer_name` varchar(150) NOT NULL,
  `customer_email` varchar(150) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `shipping_address` text NOT NULL,
  `address_line2` varchar(255) DEFAULT NULL,
  `city` varchar(100) NOT NULL,
  `state` varchar(100) NOT NULL,
  `pincode` varchar(20) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `coupon_code` varchar(50) DEFAULT NULL,
  `shipping_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `grand_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('COD','ONLINE') NOT NULL DEFAULT 'COD',
  `payment_status` enum('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  `order_status` enum('pending','confirmed','processing','packed','shipped','out_for_delivery','delivered','cancelled','returned') NOT NULL DEFAULT 'pending',
  `order_notes` text DEFAULT NULL,
  `tracking_number` varchar(100) DEFAULT NULL,
  `delivery_partner` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order_number` (`order_number`),
  KEY `idx_order_user` (`user_id`),
  KEY `idx_order_status` (`order_status`),
  KEY `idx_order_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample Seed Orders
INSERT INTO `orders` (`id`, `order_number`, `user_id`, `customer_name`, `customer_email`, `customer_phone`, `shipping_address`, `address_line2`, `city`, `state`, `pincode`, `subtotal`, `discount_amount`, `coupon_code`, `shipping_fee`, `tax_amount`, `grand_total`, `payment_method`, `payment_status`, `order_status`, `order_notes`, `tracking_number`, `delivery_partner`, `created_at`) VALUES
(1, 'LK202608280001', 1, 'Priya Raman', 'customer@lakshankart.com', '9876543210', 'No 45, Gandhi Nagar, 2nd Main Road', 'Near Anna Park', 'Chennai', 'Tamil Nadu', '600028', 1248.00, 100.00, 'LAKSHAN10', 0.00, 0.00, 1148.00, 'COD', 'pending', 'delivered', 'Please deliver after 4 PM', 'STEX98234710', 'Delhivery Express', '2026-08-25 14:30:00'),
(2, 'LK202608280002', 1, 'Karthik Raja', 'karthik@example.com', '9443210987', 'Flat 302, Green Meadows', 'OMR Road', 'Chennai', 'Tamil Nadu', '600096', 1598.00, 150.00, 'FESTIVE150', 0.00, 0.00, 1448.00, 'ONLINE', 'paid', 'shipped', 'Leave with security if not home', 'BLDART552199', 'Blue Dart', '2026-08-27 10:15:00'),
(3, 'LK202608280003', NULL, 'Deepak S', 'deepak@sample.com', '9884512345', '12/4 Temple Street, K.K. Nagar', 'Opp. Bank of Baroda', 'Madurai', 'Tamil Nadu', '625020', 699.00, 0.00, NULL, 50.00, 0.00, 749.00, 'COD', 'pending', 'confirmed', 'Happy Birthday cake custom message', NULL, NULL, '2026-08-28 09:40:00');

-- --------------------------------------------------------
-- Table: order_items
-- --------------------------------------------------------
DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `sku` varchar(100) DEFAULT NULL,
  `variant_info` varchar(255) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `total_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `custom_data` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_order_item_order` (`order_id`),
  KEY `fk_order_item_prod` (`product_id`),
  CONSTRAINT `fk_order_item_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `sku`, `variant_info`, `price`, `quantity`, `total_price`, `custom_data`) VALUES
(1, 1, 1, 'Royal Navy Classic Pique Polo T-Shirt', 'LK-POLO-NAV-L', 'Size: L', 599.00, 1, 599.00, NULL),
(2, 1, 2, 'Maroon Elegance Solid Cotton Polo', 'LK-POLO-MAR-L', 'Size: L', 649.00, 1, 649.00, NULL),
(3, 2, 6, 'Pure Chanderi Silk Blend Festive Anarkali Kurti', 'LK-LADIES-KURTI-01', 'Standard', 1499.00, 1, 1499.00, NULL),
(4, 2, 9, 'Traditional Wood Cold-Pressed Virgin Coconut Oil (Marachekku)', 'LK-OIL-COC-1L', 'Volume: 1 Litre', 360.00, 1, 360.00, NULL),
(5, 3, 11, 'Classic Belgian Chocolate Truffle Celebration Cake', 'LK-CAKE-TRUF-1KG-EGG', 'Weight: 1 Kg (Eggless)', 699.00, 1, 699.00, 'Message: Happy 25th Anniversary Mom & Dad! Delivery: 29 Aug 6-8 PM');

-- --------------------------------------------------------
-- Table: coupon_usage
-- --------------------------------------------------------
DROP TABLE IF EXISTS `coupon_usage`;
CREATE TABLE `coupon_usage` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coupon_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `order_id` int(11) NOT NULL,
  `used_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_cpn_usage_cpn` (`coupon_id`),
  KEY `fk_cpn_usage_order` (`order_id`),
  CONSTRAINT `fk_cpn_usage_cpn` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cpn_usage_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `coupon_usage` (`id`, `coupon_id`, `user_id`, `order_id`) VALUES
(1, 1, 1, 1),
(2, 2, 1, 2);

-- --------------------------------------------------------
-- Table: stock_movements
-- --------------------------------------------------------
DROP TABLE IF EXISTS `stock_movements`;
CREATE TABLE `stock_movements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `variant_id` int(11) DEFAULT NULL,
  `movement_type` enum('added','sold','adjusted','returned') NOT NULL,
  `quantity` int(11) NOT NULL,
  `reference_id` varchar(100) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_stk_prod` (`product_id`),
  CONSTRAINT `fk_stk_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `stock_movements` (`id`, `product_id`, `variant_id`, `movement_type`, `quantity`, `reference_id`, `notes`) VALUES
(1, 1, NULL, 'added', 100, 'PO-2026-001', 'Initial warehouse stock'),
(2, 1, 3, 'sold', -1, 'LK202608280001', 'Order checkout'),
(3, 2, 7, 'sold', -1, 'LK202608280001', 'Order checkout'),
(4, 9, 14, 'sold', -1, 'LK202608280002', 'Order checkout');

-- --------------------------------------------------------
-- Table: banners
-- --------------------------------------------------------
DROP TABLE IF EXISTS `banners`;
CREATE TABLE `banners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `button_text` varchar(100) DEFAULT 'Shop Now',
  `button_url` varchar(255) DEFAULT 'shop.php',
  `desktop_image` varchar(255) NOT NULL,
  `mobile_image` varchar(255) DEFAULT NULL,
  `banner_type` enum('hero','promotional','strip') NOT NULL DEFAULT 'hero',
  `display_order` int(11) NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `banners` (`id`, `title`, `subtitle`, `button_text`, `button_url`, `desktop_image`, `mobile_image`, `banner_type`, `display_order`, `status`) VALUES
(1, 'Premium Combed Cotton Polo Collection', 'Experience Luxury Daily Wear at Honest Prices | Starting ₹599', 'Explore Men\'s Polo', 'shop.php?category=plain-mens-polo-t-shirts', 'hero_banner_1.jpg', 'hero_banner_1_mob.jpg', 'hero', 1, 1),
(2, 'Festive Ethnic & Kids Wear Extravaganza', 'Vibrant Traditional Designs Crafted with Pure Cotton Comfort', 'Shop Festive Collection', 'shop.php?category=kids-wear', 'hero_banner_2.jpg', 'hero_banner_2_mob.jpg', 'hero', 2, 1),
(3, '100% Cold-Pressed Traditional Chekku Oils', 'Authentic Wood Pressed Virgin Coconut & Sesame Oils For Wholesome Living', 'Buy Pure Oils', 'shop.php?category=coconut-oil', 'hero_banner_3.jpg', 'hero_banner_3_mob.jpg', 'hero', 3, 1),
(4, 'Freshly Baked Celebration Cakes', 'Same-Day Midnight Delivery Across Town for Your Cherished Moments', 'Order Fresh Cakes', 'shop.php?category=cakes', 'promo_banner_1.jpg', 'promo_banner_1.jpg', 'promotional', 1, 1);

-- --------------------------------------------------------
-- Table: homepage_sections
-- --------------------------------------------------------
DROP TABLE IF EXISTS `homepage_sections`;
CREATE TABLE `homepage_sections` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `section_key` varchar(50) NOT NULL UNIQUE,
  `title` varchar(150) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `display_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `content_json` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `homepage_sections` (`id`, `section_key`, `title`, `subtitle`, `display_order`, `is_active`, `content_json`) VALUES
(1, 'announcement_bar', 'Top Announcement Bar', 'Storewide Highlights', 1, 1, '["FREE SHIPPING ON ORDERS ABOVE ₹999", "CASH ON DELIVERY AVAILABLE ACROSS INDIA", "100% PURE COMBED COTTON APPAREL", "NEW ARRIVALS LIVE - EXTRA 10% OFF CODE: LAKSHAN10"]'),
(2, 'hero_slider', 'Hero Promotional Banner Slider', 'Main Top Carousel', 2, 1, NULL),
(3, 'feature_strip', 'Why Shop With Lakshan Kart', 'Our Promises to You', 3, 1, '[{"icon":"bi-truck","title":"Free Shipping","desc":"On all orders over ₹999"},{"icon":"bi-cash-coin","title":"Cash on Delivery","desc":"Pay comfortably at your doorstep"},{"icon":"bi-shield-check","title":"100% Authentic Quality","desc":"Direct from trusted master craftsmen"},{"icon":"bi-arrow-counterclockwise","title":"Easy 7-Day Returns","desc":"Hassle-free exchange policy"},{"icon":"bi-headset","title":"24/7 Dedicated Support","desc":"WhatsApp & call assistance"}]'),
(4, 'category_grid', 'Shop By Category', 'Explore Curated Collections Tailored For You', 4, 1, NULL),
(5, 'new_arrivals', 'New Arrivals', 'Fresh Styles & Artisan Additions', 5, 1, NULL),
(6, 'promotional_banner', 'Exclusive Festive Deals', 'Unmatched Quality & Prices', 6, 1, NULL),
(7, 'bestsellers', 'Best Sellers', 'Loved & Trusted by Thousands of Shoppers', 7, 1, NULL),
(8, 'featured_products', 'Featured Picks', 'Handpicked Recommendations For Every Household', 8, 1, NULL),
(9, 'trending_products', 'Trending Now', 'What Everyone Is Loving This Week', 9, 1, NULL),
(10, 'testimonials', 'What Our Customers Say', 'Genuine Reviews from Satisfied Customers', 10, 1, '[{"name":"Ananya S.","city":"Chennai","review":"The Men\'s Polo T-Shirts have fantastic fabric quality. Even after 10 washes, color and softness remain just like day one!","rating":5},{"name":"Ramesh Babu","city":"Coimbatore","review":"The cold-pressed coconut oil is genuinely 100% pure. Aroma and taste remind me of traditional homemade Chekku oil.","rating":5},{"name":"Meera Venkat","city":"Bangalore","review":"The chocolate truffle cake was fresh, beautifully customized, and delivered right on time for my daughter\'s birthday!","rating":5}]'),
(11, 'newsletter', 'Stay Connected With Lakshan Kart', 'Subscribe for exclusive offers, early VIP sales, and new collection launches.', 11, 1, NULL);

-- --------------------------------------------------------
-- Table: reviews
-- --------------------------------------------------------
DROP TABLE IF EXISTS `reviews`;
CREATE TABLE `reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `customer_name` varchar(100) NOT NULL,
  `rating` tinyint(1) NOT NULL DEFAULT 5,
  `review_text` text NOT NULL,
  `is_verified_purchase` tinyint(1) NOT NULL DEFAULT 1,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'approved',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_rev_product` (`product_id`),
  CONSTRAINT `fk_rev_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `reviews` (`id`, `product_id`, `user_id`, `customer_name`, `rating`, `review_text`, `is_verified_purchase`, `status`) VALUES
(1, 1, 1, 'Priya Raman', 5, 'Exceptional quality polo! The fabric feels heavy and super premium, matching international luxury brands at a fraction of the cost.', 1, 'approved'),
(2, 1, NULL, 'Vignesh K', 5, 'Perfect fit around the chest and arms. Collar stays flat without curling. Will definitely order the other colors.', 1, 'approved'),
(3, 9, 1, 'Saraswathi M', 5, 'Superb cold pressed coconut oil. You can feel the real Marachekku aroma as soon as you open the bottle. Highly recommended!', 1, 'approved'),
(4, 11, NULL, 'Gautham R', 5, 'Ordered for my mom’s birthday. The Belgian chocolate truffle was rich, decadent and delivered impeccably fresh!', 1, 'approved');

-- --------------------------------------------------------
-- Table: settings
-- --------------------------------------------------------
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` longtext DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'Lakshan Kart'),
('site_tagline', 'Premium Lifestyle, Apparel & Pure Essentials'),
('site_logo', 'lakshan_logo.png'),
('site_favicon', 'favicon.ico'),
('currency_symbol', '₹'),
('currency_code', 'INR'),
('phone', '+91 98765 43210'),
('whatsapp', '919876543210'),
('email', 'support@lakshankart.com'),
('address', 'No. 128, Heritage Commercial Complex, Anna Salai, Chennai, Tamil Nadu 600002, India'),
('shipping_charge', '50.00'),
('free_shipping_threshold', '999.00'),
('cod_enabled', '1'),
('online_payment_enabled', '1'),
('tax_rate', '0.00'),
('order_prefix', 'LK'),
('facebook_url', 'https://facebook.com/lakshankart'),
('instagram_url', 'https://instagram.com/lakshankart'),
('youtube_url', 'https://youtube.com/lakshankart'),
('whatsapp_order_enabled', '1'),
('footer_about', 'Lakshan Kart is India\'s premier destination for high-grade 100% combed cotton plain polo t-shirts, festive family wear, traditional Marachekku cold-pressed oils, and fresh artisanal celebration cakes.'),
('shipping_policy', 'We provide prompt delivery across all Indian pincodes via premier courier partners (Blue Dart, Delhivery). Orders are dispatched within 24-48 hours. Free shipping applies on orders above ₹999.'),
('return_policy', 'Enjoy our hassle-free 7-day return and exchange policy on all apparel. Items must be unused with original tags intact. Perishable items like cakes and opened oil bottles are non-returnable.'),
('privacy_policy', 'At Lakshan Kart, we value your trust and are committed to protecting your privacy. Your personal information is encrypted and never shared with third parties without your explicit consent.'),
('terms_conditions', 'By using Lakshan Kart, you agree to our terms of service. All prices are listed in Indian Rupees (INR) inclusive of applicable taxes.');

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;
