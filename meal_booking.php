<?php
// Set the default timezone to Asia/Dhaka (GMT+6)
date_default_timezone_set('Asia/Dhaka');
include '../includes/auth.php';
check_student_auth();

include '../config/database.php';
include '../includes/functions.php';

$student_id = $_SESSION['student_id'];

// Check if student has paid for previous month
$previous_month = date('Y-m', strtotime('-1 month'));
$has_paid_previous = has_paid_previous_month($student_id, $pdo);

// Handle meal status change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $has_paid_previous) {
    // Check if this is a "disable all" request
    if (isset($_POST['action']) && $_POST['action'] == 'disable_all') {
        $date = $_POST['date'];
        
        // Check if deadline is met (previous day 6 PM)
        if (is_meal_deadline_passed($date)) {
            $_SESSION['error'] = "Cannot change meal status after deadline (6 PM previous day)";
        } else {
            // Disable all meals for this date
            $meal_types = ['breakfast', 'lunch', 'dinner'];
            foreach ($meal_types as $meal_type) {
                // Check if record exists
                $stmt = $pdo->prepare("
                    SELECT id FROM meal_bookings 
                    WHERE student_id = ? AND booking_date = ? AND meal_type = ?
                ");
                $stmt->execute([$student_id, $date, $meal_type]);
                
                if ($stmt->rowCount() > 0) {
                    // Update existing record
                    $stmt = $pdo->prepare("
                        UPDATE meal_bookings SET status = 'OFF' 
                        WHERE student_id = ? AND booking_date = ? AND meal_type = ?
                    ");
                    $stmt->execute([$student_id, $date, $meal_type]);
                } else {
                    // Insert new record
                    $stmt = $pdo->prepare("
                        INSERT INTO meal_bookings (student_id, meal_type, booking_date, status) 
                        VALUES (?, ?, ?, 'OFF')
                    ");
                    $stmt->execute([$student_id, $meal_type, $date]);
                }
            }
            
            $_SESSION['success'] = "All meals disabled successfully!";
        }
    } 
    // Check if this is an "enable all" request
    else if (isset($_POST['action']) && $_POST['action'] == 'enable_all') {
        $date = $_POST['date'];
        
        // Check if deadline is met (previous day 6 PM)
        if (is_meal_deadline_passed($date)) {
            $_SESSION['error'] = "Cannot change meal status after deadline (6 PM previous day)";
        } else {
            // Enable all meals for this date
            $meal_types = ['breakfast', 'lunch', 'dinner'];
            foreach ($meal_types as $meal_type) {
                // Check if record exists
                $stmt = $pdo->prepare("
                    SELECT id FROM meal_bookings 
                    WHERE student_id = ? AND booking_date = ? AND meal_type = ?
                ");
                $stmt->execute([$student_id, $date, $meal_type]);
                
                if ($stmt->rowCount() > 0) {
                    // Update existing record
                    $stmt = $pdo->prepare("
                        UPDATE meal_bookings SET status = 'ON' 
                        WHERE student_id = ? AND booking_date = ? AND meal_type = ?
                    ");
                    $stmt->execute([$student_id, $date, $meal_type]);
                } else {
                    // Insert new record
                    $stmt = $pdo->prepare("
                        INSERT INTO meal_bookings (student_id, meal_type, booking_date, status) 
                        VALUES (?, ?, ?, 'ON')
                    ");
                    $stmt->execute([$student_id, $meal_type, $date]);
                }
            }
            
            $_SESSION['success'] = "All meals enabled successfully!";
        }
    }
    // Handle single meal toggle
    else {
        // Handle single meal update
        $date = $_POST['date'];
        $meal_type = $_POST['meal_type'];
        $status = $_POST['status'];
        
        // Check if deadline is met (previous day 6 PM)
        if (is_meal_deadline_passed($date)) {
            $_SESSION['error'] = "Cannot change meal status after deadline (6 PM previous day)";
        } else {
            // Check if record exists
            $stmt = $pdo->prepare("
                SELECT id FROM meal_bookings 
                WHERE student_id = ? AND booking_date = ? AND meal_type = ?
            ");
            $stmt->execute([$student_id, $date, $meal_type]);
            
            if ($stmt->rowCount() > 0) {
                // Update existing record
                $stmt = $pdo->prepare("
                    UPDATE meal_bookings SET status = ? 
                    WHERE student_id = ? AND booking_date = ? AND meal_type = ?
                ");
                $stmt->execute([$status, $student_id, $date, $meal_type]);
            } else {
                // Insert new record
                $stmt = $pdo->prepare("
                    INSERT INTO meal_bookings (student_id, meal_type, booking_date, status) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$student_id, $meal_type, $date, $status]);
            }
            
            $_SESSION['success'] = "Meal status updated successfully!";
        }
    }
    
    header("Location: meal_booking.php");
    exit();
}

// Get current month and year
$current_month = date('Y-m');
$month = date('m');
$year = date('Y');

// Get all bookings for the current month
$stmt = $pdo->prepare("
    SELECT booking_date, meal_type, status 
    FROM meal_bookings 
    WHERE student_id = ? 
    AND MONTH(booking_date) = ? 
    AND YEAR(booking_date) = ?
");
$stmt->execute([$student_id, $month, $year]);
$bookings = $stmt->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);

// Generate calendar for current month only with OFF as default
$days_in_month = cal_days_in_month(CAL_GREGORIAN, $month, $year);
$calendar = [];

for ($day = 1; $day <= $days_in_month; $day++) {
    $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
    $calendar[$date] = [
        'breakfast' => 'OFF', // Default is OFF
        'lunch' => 'OFF',
        'dinner' => 'OFF'
    ];
    
    // Override with actual bookings
    if (isset($bookings[$date])) {
        foreach ($bookings[$date] as $booking) {
            $calendar[$date][$booking['meal_type']] = $booking['status'];
        }
    }
}

// Calculate monthly meal totals
$total_breakfast = 0;
$total_lunch = 0;
$total_dinner = 0;

foreach ($calendar as $date => $meals) {
    if ($meals['breakfast'] === 'ON') {
        $total_breakfast++;
    }
    if ($meals['lunch'] === 'ON') {
        $total_lunch++;
    }
    if ($meals['dinner'] === 'ON') {
        $total_dinner++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meal Booking - Meal Management System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css   ">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #6c757d;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
            --light: #f8f9fa;
            --dark: #343a40;
            --white: #ffffff;
            --gray-100: #f8f9fa;
            --gray-200: #e9ecef;
            --gray-300: #dee2e6;
            --gray-400: #ced4da;
            --gray-500: #adb5bd;
            --gray-600: #6c757d;
            --gray-700: #495057;
            --gray-800: #343a40;
            --gray-900: #212529;
            --border-radius: 12px;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1), 0 1px 3px rgba(0,0,0,0.08);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1), 0 5px 10px rgba(0,0,0,0.05);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f7fb;
            color: var(--gray-800);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header Styles */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--gray-200);
        }

        .page-title {
            font-size: 28px;
            font-weight: 700;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-title i {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            padding: 12px;
            border-radius: 10px;
            color: white;
        }

        /* Alert Styles */
        .alert {
            padding: 16px 20px;
            border-radius: var(--border-radius);
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: var(--shadow-sm);
        }

        .alert-success {
            background-color: #e6f7ee;
            color: #0d6832;
            border-left: 4px solid var(--success);
        }

        .alert-error {
            background-color: #fde8e8;
            color: #c81e1e;
            border-left: 4px solid var(--danger);
        }

        .alert i {
            font-size: 20px;
        }

        /* Payment Alert */
        .payment-alert {
            background: linear-gradient(135deg, #ff9a9e 0%, #fad0c4 100%);
            color: var(--gray-800);
            padding: 20px;
            border-radius: var(--border-radius);
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: var(--shadow-md);
        }

        .payment-alert i {
            font-size: 24px;
            color: #d35656;
        }

        .payment-alert a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            padding: 8px 16px;
            background: white;
            border-radius: 6px;
            margin-left: 10px;
            transition: var(--transition);
        }

        .payment-alert a:hover {
            background: var(--primary);
            color: white;
        }

        /* Dashboard Cards */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .dashboard-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 24px;
            box-shadow: var(--shadow-md);
            transition: var(--transition);
            display: flex;
            flex-direction: column;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .card-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--gray-600);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .card-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .breakfast .card-icon {
            background: rgba(255, 193, 7, 0.2);
            color: #ffc107;
        }

        .lunch .card-icon {
            background: rgba(40, 167, 69, 0.2);
            color: #28a745;
        }

        .dinner .card-icon {
            background: rgba(220, 53, 69, 0.2);
            color: #dc3545;
        }

        .card-value {
            font-size: 32px;
            font-weight: 700;
            margin: 8px 0;
        }

        .card-footer {
            color: var(--gray-500);
            font-size: 14px;
            margin-top: 8px;
        }

        /* Calendar Section */
        .calendar-section {
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-md);
            margin-bottom: 30px;
        }

        .section-header {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 20px 24px;
        }

        .section-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-subtitle {
            font-size: 14px;
            opacity: 0.9;
        }

        .calendar-container {
            padding: 24px;
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .day-card {
            background: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
            padding: 20px;
            transition: var(--transition);
            border: 1px solid var(--gray-200);
        }

        .day-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }

        .day-card.today {
            border: 2px solid var(--primary);
            background: linear-gradient(135deg, rgba(67, 97, 238, 0.05), rgba(58, 86, 212, 0.05));
        }

        .day-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--gray-200);
        }

        .date-display {
            font-size: 18px;
            font-weight: 700;
            color: var(--gray-800);
        }

        .day-name {
            font-size: 14px;
            color: var(--gray-600);
            font-weight: 500;
        }

        .today-badge {
            background: var(--primary);
            color: white;
            font-size: 12px;
            padding: 4px 10px;
            border-radius: 20px;
            font-weight: 600;
        }

        .meals-container {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin: 16px 0;
        }

        .meal-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 16px;
            background: var(--gray-100);
            border-radius: 8px;
        }

        .meal-label {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }

        .meal-icon {
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            font-size: 12px;
            color: white;
        }

        .breakfast-icon {
            background: #ffc107;
        }

        .lunch-icon {
            background: #28a745;
        }

        .dinner-icon {
            background: #dc3545;
        }

        .meal-status {
            padding: 6px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 14px;
            min-width: 70px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .meal-status.ON {
            background-color: #e6f7ee;
            color: #28a745;
        }

        .meal-status.OFF {
            background-color: #fde8e8;
            color: #dc3545;
        }

        .meal-status:hover {
            transform: scale(1.05);
            box-shadow: var(--shadow-sm);
        }

        .actions-container {
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid var(--gray-200);
        }

        .meal-toggle {
            display: flex;
            justify-content: center;
            gap: 12px;
        }

        .toggle-btn {
            padding: 10px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 110px;
            justify-content: center;
        }

        .toggle-on {
            background-color: var(--success);
            color: white;
        }

        .toggle-on:hover {
            background-color: #218838;
            transform: translateY(-2px);
        }

        .toggle-off {
            background-color: var(--danger);
            color: white;
        }

        .toggle-off:hover {
            background-color: #c82333;
            transform: translateY(-2px);
        }

        .toggle-btn:disabled {
            background-color: var(--gray-400);
            cursor: not-allowed;
            transform: none;
        }

        .edit-message {
            text-align: center;
            color: var(--gray-500);
            font-style: italic;
            padding: 10px;
            font-weight: 500;
            font-size: 14px;
        }

        /* Footer */
        .footer {
            text-align: center;
            padding: 20px;
            color: var(--gray-600);
            font-size: 14px;
            margin-top: 40px;
        }

        /* Responsive Styles */
        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .calendar-grid {
                grid-template-columns: 1fr;
            }
            
            .meal-toggle {
                flex-direction: column;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 15px;
            }
            
            .day-card {
                padding: 16px;
            }
            
            .meal-item {
                padding: 10px;
            }
            
            .toggle-btn {
                min-width: auto;
                padding: 8px 12px;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1 class="page-title"><i class="fas fa-utensils"></i> Meal Booking</h1>
        </div>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!$has_paid_previous): ?>
            <div class="payment-alert">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>Payment Required</strong>
                    <p>You need to <a href="payment.php">pay your previous month's bill</a> to activate meal booking for this month.</p>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Dashboard Section -->
        <div class="dashboard-grid">
            <div class="dashboard-card breakfast">
                <div class="card-header">
                    <div class="card-title">Breakfast</div>
                    <div class="card-icon">
                        <i class="fas fa-bread-slice"></i>
                    </div>
                </div>
                <div class="card-value"><?php echo $total_breakfast; ?></div>
                <div class="card-footer">Meals This Month</div>
            </div>
            
            <div class="dashboard-card lunch">
                <div class="card-header">
                    <div class="card-title">Lunch</div>
                    <div class="card-icon">
                        <i class="fas fa-hamburger"></i>
                    </div>
                </div>
                <div class="card-value"><?php echo $total_lunch; ?></div>
                <div class="card-footer">Meals This Month</div>
            </div>
            
            <div class="dashboard-card dinner">
                <div class="card-header">
                    <div class="card-title">Dinner</div>
                    <div class="card-icon">
                        <i class="fas fa-fish"></i>
                    </div>
                </div>
                <div class="card-value"><?php echo $total_dinner; ?></div>
                <div class="card-footer">Meals This Month</div>
            </div>
        </div>
        
        <!-- Calendar Section -->
        <div class="calendar-section">
            <div class="section-header">
                <div class="section-title">
                    <i class="fas fa-calendar-alt"></i>
                    Meal Calendar
                </div>
                <div class="section-subtitle">
                    <?php echo date('F Y'); ?> - Click on meal status to toggle ON/OFF
                </div>
            </div>
            
            <div class="calendar-container">
                <div class="calendar-grid">
                    <?php foreach ($calendar as $date => $meals): ?>
                        <?php
                        $date_obj = new DateTime($date);
                        $today = new DateTime();
                        $is_past = $date_obj < $today;
                        $is_today = $date_obj->format('Y-m-d') == $today->format('Y-m-d');
                        $is_weekend = in_array($date_obj->format('w'), [0, 6]);
                        $can_edit = $has_paid_previous && !$is_past && !is_meal_deadline_passed($date);
                        ?>
                        <div class="day-card <?php echo $is_today ? 'today' : ''; ?>">
                            <div class="day-header">
                                <div>
                                    <div class="date-display"><?php echo $date_obj->format('M j'); ?></div>
                                    <div class="day-name"><?php echo $date_obj->format('l'); ?></div>
                                </div>
                                <?php if ($is_today): ?>
                                    <div class="today-badge">Today</div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="meals-container">
                                <div class="meal-item">
                                    <span class="meal-label">
                                        <span class="meal-icon breakfast-icon"><i class="fas fa-egg"></i></span>
                                        Breakfast
                                    </span>
                                    <?php if ($can_edit): ?>
                                        <span class="meal-status <?php echo $meals['breakfast']; ?>" 
                                              onclick="toggleMeal('<?php echo $date; ?>', 'breakfast', '<?php echo $meals['breakfast']; ?>')">
                                            <i class="fas fa-<?php echo $meals['breakfast'] === 'ON' ? 'check' : 'times'; ?>"></i>
                                            <?php echo $meals['breakfast']; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="meal-status <?php echo $meals['breakfast']; ?>">
                                            <i class="fas fa-<?php echo $meals['breakfast'] === 'ON' ? 'check' : 'times'; ?>"></i>
                                            <?php echo $meals['breakfast']; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="meal-item">
                                    <span class="meal-label">
                                        <span class="meal-icon lunch-icon"><i class="fas fa-utensils"></i></span>
                                        Lunch
                                    </span>
                                    <?php if ($can_edit): ?>
                                        <span class="meal-status <?php echo $meals['lunch']; ?>" 
                                              onclick="toggleMeal('<?php echo $date; ?>', 'lunch', '<?php echo $meals['lunch']; ?>')">
                                            <i class="fas fa-<?php echo $meals['lunch'] === 'ON' ? 'check' : 'times'; ?>"></i>
                                            <?php echo $meals['lunch']; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="meal-status <?php echo $meals['lunch']; ?>">
                                            <i class="fas fa-<?php echo $meals['lunch'] === 'ON' ? 'check' : 'times'; ?>"></i>
                                            <?php echo $meals['lunch']; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="meal-item">
                                    <span class="meal-label">
                                        <span class="meal-icon dinner-icon"><i class="fas fa-mortar-pestle"></i></span>
                                        Dinner
                                    </span>
                                    <?php if ($can_edit): ?>
                                        <span class="meal-status <?php echo $meals['dinner']; ?>" 
                                              onclick="toggleMeal('<?php echo $date; ?>', 'dinner', '<?php echo $meals['dinner']; ?>')">
                                            <i class="fas fa-<?php echo $meals['dinner'] === 'ON' ? 'check' : 'times'; ?>"></i>
                                            <?php echo $meals['dinner']; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="meal-status <?php echo $meals['dinner']; ?>">
                                            <i class="fas fa-<?php echo $meals['dinner'] === 'ON' ? 'check' : 'times'; ?>"></i>
                                            <?php echo $meals['dinner']; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="actions-container">
                                <?php if ($can_edit): ?>
                                    <div class="meal-toggle">
                                        <?php if (!($meals['breakfast'] === 'ON' && $meals['lunch'] === 'ON' && $meals['dinner'] === 'ON')): ?>
                                            <button class="toggle-btn toggle-on" onclick="enableAllMeals('<?php echo $date; ?>')">
                                                <i class="fas fa-check-circle"></i> All ON
                                            </button>
                                        <?php endif; ?>
                                        <?php if (!($meals['breakfast'] === 'OFF' && $meals['lunch'] === 'OFF' && $meals['dinner'] === 'OFF')): ?>
                                            <button class="toggle-btn toggle-off" onclick="disableAllMeals('<?php echo $date; ?>')">
                                                <i class="fas fa-times-circle"></i> All OFF
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="edit-message">
                                        <i class="fas fa-lock"></i> Editing not available
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Hidden form for AJAX submissions -->
    <form id="mealForm" method="POST" style="display: none;">
        <input type="hidden" id="mealDate" name="date">
        <input type="hidden" id="mealType" name="meal_type">
        <input type="hidden" id="mealStatus" name="status" value="ON">
    </form>
    
    <!-- Hidden form for disable all meals -->
    <form id="disableAllForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="disable_all">
        <input type="hidden" id="disableAllDate" name="date">
    </form>
    
    <!-- Hidden form for enable all meals -->
    <form id="enableAllForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="enable_all">
        <input type="hidden" id="enableAllDate" name="date">
    </form>
    
    <script>
        function toggleMeal(date, mealType, currentStatus) {
            // Toggle the status
            const newStatus = currentStatus === 'ON' ? 'OFF' : 'ON';
            
            document.getElementById('mealDate').value = date;
            document.getElementById('mealType').value = mealType;
            document.getElementById('mealStatus').value = newStatus;
            document.getElementById('mealForm').submit();
        }
        
        function disableAllMeals(date) {
            if (confirm('Turn OFF all meals for ' + date + '?')) {
                document.getElementById('disableAllDate').value = date;
                document.getElementById('disableAllForm').submit();
            }
        }
        
        function enableAllMeals(date) {
            if (confirm('Turn ON all meals for ' + date + '?')) {
                document.getElementById('enableAllDate').value = date;
                document.getElementById('enableAllForm').submit();
            }
        }
    </script>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>
