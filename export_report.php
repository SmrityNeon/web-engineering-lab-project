<?php
include '../includes/auth.php';
check_admin_auth();

include '../config/database.php';

// Get the selected month
$selected_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m', strtotime('-1 month'));

// Get meal prices for the selected month
$stmt = $pdo->prepare("
    SELECT mp1.* FROM meal_prices mp1
    JOIN (
        SELECT meal_type, MAX(effective_date) as max_date 
        FROM meal_prices 
        WHERE effective_date <= ?
        GROUP BY meal_type
    ) mp2 ON mp1.meal_type = mp2.meal_type AND mp1.effective_date = mp2.max_date
");
$last_day_of_month = date('Y-m-t', strtotime($selected_month . '-01'));
$stmt->execute([$last_day_of_month]);
$prices = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Get all students with their meal counts and amounts due
$stmt = $pdo->prepare("
    SELECT 
        s.name, s.roll_number, s.email,
        COALESCE(SUM(mb.meal_type = 'breakfast' AND mb.status = 'ON'), 0) as breakfast_count,
        COALESCE(SUM(mb.meal_type = 'lunch' AND mb.status = 'ON'), 0) as lunch_count,
        COALESCE(SUM(mb.meal_type = 'dinner' AND mb.status = 'ON'), 0) as dinner_count,
        COALESCE(SUM(mb.status = 'ON'), 0) as total_meals,
        (COALESCE(SUM(mb.meal_type = 'breakfast' AND mb.status = 'ON'), 0) * ?) +
        (COALESCE(SUM(mb.meal_type = 'lunch' AND mb.status = 'ON'), 0) * ?) +
        (COALESCE(SUM(mb.meal_type = 'dinner' AND mb.status = 'ON'), 0) * ?) as total_amount,
        p.status as payment_status
    FROM students s
    LEFT JOIN meal_bookings mb ON s.id = mb.student_id 
        AND DATE_FORMAT(mb.booking_date, '%Y-%m') = ?
    LEFT JOIN payments p ON s.id = p.student_id 
        AND p.month_year = ? 
        AND p.status = 'approved'
    GROUP BY s.id
    ORDER BY s.name
");
$stmt->execute([
    $prices['breakfast']['price'] ?? 0,
    $prices['lunch']['price'] ?? 0,
    $prices['dinner']['price'] ?? 0,
    $selected_month,
    $selected_month
]);
$billing_data = $stmt->fetchAll();

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=meal_report_' . $selected_month . '.csv');

// Create output stream
$output = fopen('php://output', 'w');

// Add CSV headers
fputcsv($output, [
    'Student Name', 
    'Roll Number', 
    'Email',
    'Breakfast Meals', 
    'Lunch Meals', 
    'Dinner Meals', 
    'Total Meals',
    'Amount Due',
    'Payment Status'
]);

// Add data rows
foreach ($billing_data as $data) {
    fputcsv($output, [
        $data['name'],
        $data['roll_number'],
        $data['email'],
        $data['breakfast_count'],
        $data['lunch_count'],
        $data['dinner_count'],
        $data['total_meals'],
        number_format($data['total_amount'], 2),
        ($data['payment_status'] == 'approved') ? 'Paid' : 'Pending'
    ]);
}

fclose($output);
exit();
