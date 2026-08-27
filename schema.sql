-- NovaMart MySQL Database Schema
-- Database: novamart_db

CREATE DATABASE IF NOT EXISTS `novamart_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `novamart_db`;

-- --------------------------------------------------------
-- Table structure for users (Registered Customers)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for products
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `original_price` decimal(10,2) DEFAULT NULL,
  `category` varchar(100) NOT NULL,
  `image` varchar(500) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 10,
  `featured` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for orders
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `order_code` varchar(50) NOT NULL UNIQUE,
  `customer_name` varchar(150) NOT NULL,
  `customer_email` varchar(150) NOT NULL,
  `customer_phone` varchar(50) NOT NULL,
  `shipping_address` text NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for order_items
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for admins
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Sample Admin Seed (admin / admin123)
-- --------------------------------------------------------
INSERT INTO `admins` (`username`, `password`, `name`) 
VALUES ('admin', '$2y$10$vI8aWBnW3fID.ZQ4/zo1G.q1l0qg6kE0e0aT5U3k0E7nL9rYQ3m0C', 'Store Administrator')
ON DUPLICATE KEY UPDATE `username`=`username`;

-- --------------------------------------------------------
-- Sample Customer Seed (john@example.com / user123)
-- --------------------------------------------------------
INSERT INTO `users` (`name`, `email`, `password`, `phone`, `address`)
VALUES ('John Doe', 'john@example.com', '$2y$10$6RzM49q0V4Q6dFm1LqG1eex50h2R63j5O49pX4qR4K8y9aW5Z9f1u', '+1 (555) 234-5678', '742 Evergreen Terrace, Springfield, OR 97477')
ON DUPLICATE KEY UPDATE `email`=`email`;

-- --------------------------------------------------------
-- Sample Products Seed
-- --------------------------------------------------------
INSERT INTO `products` (`name`, `description`, `price`, `original_price`, `category`, `image`, `stock`, `featured`) VALUES
('Wireless Noise-Canceling Headphones', 'Premium over-ear wireless headphones with active noise cancellation, 30-hour battery life, and crystal-clear sound fidelity.', 2999.00, 3999.00, 'Electronics', 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=600&auto=format&fit=crop&q=80', 15, 1),
('Minimalist Smart Watch Series 7', 'Track your fitness, heart rate, sleep, and receive notifications seamlessly on a vivid AMOLED touch display with water resistance.', 4499.00, 5999.00, 'Electronics', 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=600&auto=format&fit=crop&q=80', 20, 1),
('Vintage Leather Backpack', 'Handcrafted full-grain leather backpack with padded laptop sleeve, multiple compartments, and durable brass zippers.', 1899.00, 2499.00, 'Fashion', 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=600&auto=format&fit=crop&q=80', 8, 1),
('Ergonomic Mechanical Keyboard', 'Custom RGB backlit mechanical keyboard with hot-swappable tactile switches, aluminum frame, and detachable USB-C cable.', 3299.00, 4299.00, 'Electronics', 'https://images.unsplash.com/photo-1587829741301-dc798b83add3?w=600&auto=format&fit=crop&q=80', 12, 1),
('Ceramic Pour-Over Coffee Dripper Set', 'Artisan ceramic coffee brewing dripper with glass carafe and measuring scoop for the ultimate morning coffee experience.', 999.00, 1299.00, 'Home & Kitchen', 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?w=600&auto=format&fit=crop&q=80', 25, 0),
('Classic Aviator Sunglasses', 'Timeless UV400 polarized aviator sunglasses with gold stainless steel frame and comfortable silicone nose pads.', 799.00, 1199.00, 'Fashion', 'https://images.unsplash.com/photo-1572635196237-14b3f281503f?w=600&auto=format&fit=crop&q=80', 30, 0),
('Nordic Desk Lamp with Wireless Charger', 'Modern Scandinavian wooden & matte metal LED desk lamp featuring adjustable brightness levels and built-in 15W Qi fast charging base.', 1499.00, 1999.00, 'Home & Kitchen', 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?w=600&auto=format&fit=crop&q=80', 18, 0),
('Stainless Steel Insulated Water Bottle (750ml)', 'Double-walled vacuum insulated flask keeping drinks ice-cold for 24 hours or piping hot for 12 hours. BPA-free & leak-proof.', 649.00, 899.00, 'Sports & Outdoors', 'https://images.unsplash.com/photo-1602143407151-7111542de6e8?w=600&auto=format&fit=crop&q=80', 40, 0);
