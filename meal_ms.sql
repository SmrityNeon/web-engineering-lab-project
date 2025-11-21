-- Meal Management System Database Setup
-- Created for XAMPP MySQL

-- Create database
CREATE DATABASE IF NOT EXISTS `meal_management` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `meal_management`;

-- Table structure for table `admins`
CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `students`
CREATE TABLE `students` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `roll_number` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roll_number` (`roll_number`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `meal_prices`
CREATE TABLE `meal_prices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `meal_type` enum('breakfast','lunch','dinner') NOT NULL,
  `price` decimal(8,2) NOT NULL,
  `effective_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `meal_bookings`
CREATE TABLE `meal_bookings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `meal_type` enum('breakfast','lunch','dinner') NOT NULL,
  `booking_date` date NOT NULL,
  `status` enum('ON','OFF') DEFAULT 'ON',
  `booked_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `meal_bookings_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `payments`
CREATE TABLE `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `month_year` varchar(7) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `transaction_id` varchar(100) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `approved_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `feedback`
CREATE TABLE `feedback` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `type` enum('complaint','suggestion') NOT NULL,
  `message` text NOT NULL,
  `status` enum('pending','in_progress','resolved') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `notifications`
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping data for table `admins`
-- Default admin password: admin123 (hashed)
INSERT INTO `admins` (`username`, `password`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Dumping data for table `meal_prices`
INSERT INTO `meal_prices` (`meal_type`, `price`, `effective_date`) VALUES
('breakfast', 30.00, '2023-01-01'),
('lunch', 50.00, '2023-01-01'),
('dinner', 50.00, '2023-01-01');

-- Dumping data for table `students`
-- Default student password: password123 (hashed)
INSERT INTO `students` (`roll_number`, `name`, `email`, `password`) VALUES
('ST001', 'John Doe', 'john.doe@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('ST002', 'Jane Smith', 'jane.smith@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('ST003', 'Robert Johnson', 'robert.johnson@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Dumping data for table `meal_bookings`
INSERT INTO `meal_bookings` (`student_id`, `meal_type`, `booking_date`, `status`) VALUES
(1, 'breakfast', '2023-10-01', 'ON'),
(1, 'lunch', '2023-10-01', 'ON'),
(1, 'dinner', '2023-10-01', 'ON'),
(1, 'breakfast', '2023-10-02', 'OFF'),
(1, 'lunch', '2023-10-02', 'ON'),
(1, 'dinner', '2023-10-02', 'ON'),
(2, 'breakfast', '2023-10-01', 'ON'),
(2, 'lunch', '2023-10-01', 'OFF'),
(2, 'dinner', '2023-10-01', 'ON'),
(3, 'breakfast', '2023-10-01', 'ON'),
(3, 'lunch', '2023-10-01', 'ON'),
(3, 'dinner', '2023-10-01', 'OFF');

-- Dumping data for table `payments`
INSERT INTO `payments` (`student_id`, `month_year`, `amount`, `transaction_id`, `status`, `approved_at`) VALUES
(1, '2023-09', 1300.00, 'TXN123456', 'approved', '2023-10-05 10:30:00'),
(2, '2023-09', 1200.00, 'TXN123457', 'approved', '2023-10-05 11:15:00'),
(3, '2023-09', 1250.00, 'TXN123458', 'pending', NULL),
(1, '2023-10', 0.00, 'TXN123459', 'pending', NULL);

-- Dumping data for table `feedback`
INSERT INTO `feedback` (`student_id`, `type`, `message`, `status`) VALUES
(1, 'complaint', 'The food was too salty yesterday.', 'resolved'),
(2, 'suggestion', 'Can we have more vegetarian options?', 'in_progress'),
(3, 'complaint', 'The dining area was not clean.', 'pending');

-- Dumping data for table `notifications`
INSERT INTO `notifications` (`student_id`, `title`, `message`) VALUES
(NULL, 'System Maintenance', 'There will be a system maintenance on Sunday from 2 AM to 4 AM.'),
(1, 'Payment Approved', 'Your payment for September has been approved.'),
(2, 'Meal Change Deadline', 'Remember to update your meal preferences by 6 PM for tomorrow.');

-- Create indexes for better performance
CREATE INDEX idx_meal_bookings_date ON meal_bookings(booking_date);
CREATE INDEX idx_meal_bookings_student_date ON meal_bookings(student_id, booking_date);
CREATE INDEX idx_payments_month ON payments(month_year);
CREATE INDEX idx_payments_status ON payments(status);
CREATE INDEX idx_feedback_status ON feedback(status);
CREATE INDEX idx_notifications_read ON notifications(is_read);
CREATE INDEX idx_notifications_student ON notifications(student_id);
