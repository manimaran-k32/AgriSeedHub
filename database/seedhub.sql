-- Agri Seed Hub System Database Schema
-- Database: seedhub

CREATE DATABASE IF NOT EXISTS `seedhub`;
USE `seedhub`;

-- --------------------------------------------------------
-- Table structure for table `admin`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `full_name` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default admin (Password: admin123)
-- Hash generated for 'admin123': $2y$10$.wtO88GU9z0hK6WPke18oOhOYBnB0wUeD0ZQz22dqLKfIVuY6Qiaq
INSERT INTO `admin` (`username`, `password`, `email`, `full_name`) VALUES
('admin', '$2y$10$.wtO88GU9z0hK6WPke18oOhOYBnB0wUeD0ZQz22dqLKfIVuY6Qiaq', 'admin@seedhub.com', 'System Administrator')
ON DUPLICATE KEY UPDATE `id`=`id`;

-- --------------------------------------------------------
-- Table structure for table `farmers`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `farmers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `address` TEXT NOT NULL,
  `status` ENUM('Active', 'Suspended') DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample farmer (Password: admin123)
INSERT INTO `farmers` (`id`, `first_name`, `last_name`, `email`, `password`, `phone`, `address`, `status`) VALUES
(1, 'Ramesh', 'Kumar', 'ramesh@gmail.com', '$2y$10$.wtO88GU9z0hK6WPke18oOhOYBnB0wUeD0ZQz22dqLKfIVuY6Qiaq', '9876543210', 'Green Valley Farm, District A, State B', 'Active')
ON DUPLICATE KEY UPDATE `id`=`id`;

-- --------------------------------------------------------
-- Table structure for table `seeds`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `seeds` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `type` VARCHAR(50) NOT NULL,
  `category` VARCHAR(50) NOT NULL,
  `variety` VARCHAR(100) NOT NULL,
  `quantity` INT NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `mfg_date` DATE NOT NULL,
  `exp_date` DATE NOT NULL,
  `image` VARCHAR(255) NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'Available',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample seeds
INSERT INTO `seeds` (`id`, `name`, `type`, `category`, `variety`, `quantity`, `unit_price`, `mfg_date`, `exp_date`, `image`, `status`) VALUES
(1, 'Sonam Paddy', 'Cereal', 'Hybrid', 'Paddy-101', 500, 45.00, '2026-05-10', '2027-05-10', NULL, 'Available'),
(2, 'Golden Sweet Corn', 'Vegetable', 'Open-pollinated', 'Corn-G2', 200, 120.00, '2026-06-01', '2027-06-01', NULL, 'Available'),
(3, 'Roma Tomato', 'Vegetable', 'Organic', 'Tomato-Roma', 150, 75.00, '2026-04-15', '2027-04-15', NULL, 'Available'),
(4, 'Red Sonal Wheat', 'Cereal', 'Hybrid', 'Wheat-Red', 80, 55.00, '2026-05-20', '2027-05-20', NULL, 'Available')
ON DUPLICATE KEY UPDATE `id`=`id`;

-- --------------------------------------------------------
-- Table structure for table `stock`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `stock` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `seed_id` INT NOT NULL UNIQUE,
  `current_stock` INT NOT NULL,
  `low_stock_threshold` INT DEFAULT 10,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`seed_id`) REFERENCES `seeds`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert stock records for the seeds
INSERT INTO `stock` (`seed_id`, `current_stock`, `low_stock_threshold`) VALUES
(1, 500, 50),
(2, 200, 20),
(3, 150, 15),
(4, 80, 10)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- --------------------------------------------------------
-- Table structure for table `orders`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `farmer_id` INT NOT NULL,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `status` ENUM('Pending', 'Approved', 'Rejected', 'Delivered') DEFAULT 'Pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`farmer_id`) REFERENCES `farmers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `order_items`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `seed_id` INT NOT NULL,
  `quantity` INT NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`seed_id`) REFERENCES `seeds`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `payments`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `method` ENUM('Cash', 'UPI', 'Card') NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `status` ENUM('Pending', 'Completed', 'Failed') DEFAULT 'Pending',
  `transaction_id` VARCHAR(100) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `deliveries`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `deliveries` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `status` ENUM('Pending', 'Packed', 'Shipped', 'Delivered', 'Cancelled', 'Failed') DEFAULT 'Pending',
  `delivery_date` DATE NULL,
  `tracker_notes` TEXT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `reports`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reports` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `report_name` VARCHAR(100) NOT NULL,
  `report_type` VARCHAR(50) NOT NULL,
  `generated_by` VARCHAR(50) NOT NULL,
  `file_path` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
