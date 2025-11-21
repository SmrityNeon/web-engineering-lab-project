<?php
// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

/**
 * Sanitize input data to prevent XSS and SQL injection
 */
function sanitize_input($data) {
    if (is_array($data)) {
        return array_map('sanitize_input', $data);
    }
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Generate a random password
 */
function generate_password($length = 8) {
    $chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_-=+;:,.?";
    $password = substr(str_shuffle($chars), 0, $length);
    return $password;
}

/**
 * Get current meal prices (fixed for PDO::FETCH_KEY_PAIR)
 */
function get_current_meal_prices($pdo) {
    try {
        $stmt = $pdo->query("
            SELECT mp1.meal_type, mp1.price 
            FROM meal_prices mp1
            JOIN (
                SELECT meal_type, MAX(effective_date) as max_date 
                FROM meal_prices 
                GROUP BY meal_type
            ) mp2 ON mp1.meal_type = mp2.meal_type AND mp1.effective_date = mp2.max_date
        ");
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (PDOException $e) {
        error_log("Error getting meal prices: " . $e->getMessage());
        return ['breakfast' => 0, 'lunch' => 0, 'dinner' => 0];
    }
}

/**
 * Calculate meal cost for a student for a specific month
 */
function calculate_meal_cost($student_id, $month_year, $pdo) {
    try {
        // Get meal prices for the month
        $stmt = $pdo->prepare("
            SELECT mp1.meal_type, mp1.price 
            FROM meal_prices mp1
            JOIN (
                SELECT meal_type, MAX(effective_date) as max_date 
                FROM meal_prices 
                WHERE effective_date <= ?
                GROUP BY meal_type
            ) mp2 ON mp1.meal_type = mp2.meal_type AND mp1.effective_date = mp2.max_date
        ");
        $last_day_of_month = date('Y-m-t', strtotime($month_year . '-01'));
        $stmt->execute([$last_day_of_month]);
        $prices = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        // Get meal counts for the student
        $stmt = $pdo->prepare("
            SELECT 
                COALESCE(SUM(meal_type = 'breakfast' AND status = 'ON'), 0) as breakfast_count,
                COALESCE(SUM(meal_type = 'lunch' AND status = 'ON'), 0) as lunch_count,
                COALESCE(SUM(meal_type = 'dinner' AND status = 'ON'), 0) as dinner_count
            FROM meal_bookings 
            WHERE student_id = ? AND DATE_FORMAT(booking_date, '%Y-%m') = ?
        ");
        $stmt->execute([$student_id, $month_year]);
        $meal_counts = $stmt->fetch();
        
        // Calculate total cost
        $total_cost = 0;
        if ($meal_counts) {
            $breakfast_price = $prices['breakfast'] ?? 0;
            $lunch_price = $prices['lunch'] ?? 0;
            $dinner_price = $prices['dinner'] ?? 0;
            
            $total_cost += ($meal_counts['breakfast_count'] * $breakfast_price);
            $total_cost += ($meal_counts['lunch_count'] * $lunch_price);
            $total_cost += ($meal_counts['dinner_count'] * $dinner_price);
        }
        
        return $total_cost;
    } catch (PDOException $e) {
        error_log("Error calculating meal cost: " . $e->getMessage());
        return 0;
    }
}

/**
 * Calculate detailed meal breakdown for a student for a specific month
 */
function calculate_meal_breakdown($student_id, $month_year, $pdo) {
    try {
        // Get meal prices for the month
        $stmt = $pdo->prepare("
            SELECT mp1.meal_type, mp1.price 
            FROM meal_prices mp1
            JOIN (
                SELECT meal_type, MAX(effective_date) as max_date 
                FROM meal_prices 
                WHERE effective_date <= ?
                GROUP BY meal_type
            ) mp2 ON mp1.meal_type = mp2.meal_type AND mp1.effective_date = mp2.max_date
        ");
        $last_day_of_month = date('Y-m-t', strtotime($month_year . '-01'));
        $stmt->execute([$last_day_of_month]);
        $prices = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        // Get meal counts for the student
        $stmt = $pdo->prepare("
            SELECT 
                COALESCE(SUM(meal_type = 'breakfast' AND status = 'ON'), 0) as breakfast_count,
                COALESCE(SUM(meal_type = 'lunch' AND status = 'ON'), 0) as lunch_count,
                COALESCE(SUM(meal_type = 'dinner' AND status = 'ON'), 0) as dinner_count
            FROM meal_bookings 
            WHERE student_id = ? AND DATE_FORMAT(booking_date, '%Y-%m') = ?
        ");
        $stmt->execute([$student_id, $month_year]);
        $meal_counts = $stmt->fetch();
        
        // Calculate costs
        $breakfast_price = $prices['breakfast'] ?? 0;
        $lunch_price = $prices['lunch'] ?? 0;
        $dinner_price = $prices['dinner'] ?? 0;
        
        $breakfast_count = $meal_counts['breakfast_count'] ?? 0;
        $lunch_count = $meal_counts['lunch_count'] ?? 0;
        $dinner_count = $meal_counts['dinner_count'] ?? 0;
        
        $breakfast_total = $breakfast_count * $breakfast_price;
        $lunch_total = $lunch_count * $lunch_price;
        $dinner_total = $dinner_count * $dinner_price;
        
        $total_amount = $breakfast_total + $lunch_total + $dinner_total;
        
        return [
            'breakfast_count' => $breakfast_count,
            'lunch_count' => $lunch_count,
            'dinner_count' => $dinner_count,
            'breakfast_price' => $breakfast_price,
            'lunch_price' => $lunch_price,
            'dinner_price' => $dinner_price,
            'breakfast_total' => $breakfast_total,
            'lunch_total' => $lunch_total,
            'dinner_total' => $dinner_total,
            'total_amount' => $total_amount
        ];
    } catch (PDOException $e) {
        error_log("Error calculating meal breakdown: " . $e->getMessage());
        return [
            'breakfast_count' => 0,
            'lunch_count' => 0,
            'dinner_count' => 0,
            'breakfast_price' => 0,
            'lunch_price' => 0,
            'dinner_price' => 0,
            'breakfast_total' => 0,
            'lunch_total' => 0,
            'dinner_total' => 0,
            'total_amount' => 0
        ];
    }
}

/**
 * Check if a student has paid for the previous month
 */
function has_paid_previous_month($student_id, $pdo) {
    try {
        $previous_month = date('Y-m', strtotime('-1 month'));
        
        $stmt = $pdo->prepare("
            SELECT status FROM payments 
            WHERE student_id = ? AND month_year = ? AND status = 'approved'
        ");
        $stmt->execute([$student_id, $previous_month]);
        
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        error_log("Error checking payment status: " . $e->getMessage());
        return false;
    }
}

/**
 * Get current meal status for a student on a specific date
 */
function get_meal_status($student_id, $date, $pdo) {
    try {
        $stmt = $pdo->prepare("
            SELECT meal_type, status FROM meal_bookings 
            WHERE student_id = ? AND booking_date = ?
        ");
        $stmt->execute([$student_id, $date]);
        $meals = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        // Default to OFF if no record exists
        return [
            'breakfast' => $meals['breakfast'] ?? 'OFF',
            'lunch' => $meals['lunch'] ?? 'OFF',
            'dinner' => $meals['dinner'] ?? 'OFF'
        ];
    } catch (PDOException $e) {
        error_log("Error getting meal status: " . $e->getMessage());
        return [
            'breakfast' => 'OFF',
            'lunch' => 'OFF',
            'dinner' => 'OFF'
        ];
    }
}

/**
 * Send notification to a student or all students
 */
function send_notification($student_id, $title, $message, $pdo) {
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (student_id, title, message) VALUES (?, ?, ?)");
        return $stmt->execute([$student_id, $title, $message]);
    } catch (PDOException $e) {
        error_log("Error sending notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Get unread notification count for a student
 */
function get_unread_notification_count($student_id, $pdo) {
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM notifications 
            WHERE (student_id = ? OR student_id IS NULL) AND is_read = FALSE
        ");
        $stmt->execute([$student_id]);
        return $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Error getting notification count: " . $e->getMessage());
        return 0;
    }
}

/**
 * Format currency
 */
function format_currency($amount) {
    return '৳' . number_format($amount, 2);
}


/**
 * Validate email format
 */
function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate date format (YYYY-MM-DD)
 */
function is_valid_date($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

/**
 * Check if meal booking deadline has passed for a specific date
 */
function is_meal_deadline_passed($date) {
    // Set timezone to GMT+6
    $timezone = new DateTimeZone('Asia/Dhaka'); // GMT+6
    
    // Current time in GMT+6
    $now = new DateTime('now', $timezone);
    
    // Booking date in GMT+6
    $booking_date = new DateTime($date, $timezone);
    
    // Calculate deadline: 6 PM (18:00) on the day before the booking
    $deadline = clone $booking_date;
    $deadline->modify('-1 day');
    $deadline->setTime(18, 0, 0); // 6 PM
    
    // Check if current time is after or equal to the deadline
    return $now >= $deadline;
}

/**
 * Get student details by ID
 */
function get_student_details($student_id, $pdo) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
        $stmt->execute([$student_id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error getting student details: " . $e->getMessage());
        return false;
    }
}

/**
 * Get admin details by ID
 */
function get_admin_details($admin_id, $pdo) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
        $stmt->execute([$admin_id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error getting admin details: " . $e->getMessage());
        return false;
    }
}
?>
