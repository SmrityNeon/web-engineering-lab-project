<?php

// Set the default timezone to Asia/Dhaka (GMT+6)
date_default_timezone_set('Asia/Dhaka');

include '../includes/auth.php';
check_student_auth();
include '../config/database.php';
// Get student details
$student_id = $_SESSION['student_id'];
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch();
// Get current month's meal stats
$current_month = date('Y-m');
$stmt = $pdo->prepare("
    SELECT meal_type, COUNT(*) as count 
    FROM meal_bookings 
    WHERE student_id = ? AND status = 'ON' 
    AND DATE_FORMAT(booking_date, '%Y-%m') = ? 
    GROUP BY meal_type
");
$stmt->execute([$student_id, $current_month]);
$meal_stats = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
// Get payment status
$stmt = $pdo->prepare("
    SELECT status FROM payments 
    WHERE student_id = ? AND month_year = ? 
    ORDER BY submitted_at DESC LIMIT 1
");
$prev_month = date('Y-m', strtotime('-1 month'));
$stmt->execute([$student_id, $prev_month]);
$payment_status = $stmt->fetchColumn();
// Get unread notifications count
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM notifications 
    WHERE (student_id = ? OR student_id IS NULL) AND is_read = FALSE
");
$stmt->execute([$student_id]);
$unread_notifications = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Meal Management System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            color: #333;
        }

        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .welcome-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.2);
            position: relative;
            overflow: hidden;
        }

        .welcome-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: float 6s ease-in-out infinite;
        }

        .welcome-content {
            position: relative;
            z-index: 2;
        }

        .welcome-greeting {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .welcome-subtitle {
            font-size: 16px;
            opacity: 0.9;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .student-info {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 20px;
            border-radius: 15px;
            margin-top: 20px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }

        .info-item {
            text-align: center;
        }

        .info-label {
            font-size: 12px;
            opacity: 0.8;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 18px;
            font-weight: 600;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            border-radius: 20px 20px 0 0;
        }

        .meal-card::before {
            background: linear-gradient(90deg, #4facfe, #00f2fe);
        }

        .payment-card::before {
            background: linear-gradient(90deg, #43e97b, #38f9d7);
        }

        .notification-card::before {
            background: linear-gradient(90deg, #fa709a, #fee140);
        }

        .stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .stat-title {
            color: #2d3748;
            font-size: 18px;
            font-weight: 600;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
        }

        .meal-icon {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
        }

        .payment-icon {
            background: linear-gradient(135deg, #43e97b, #38f9d7);
        }

        .notification-icon {
            background: linear-gradient(135deg, #fa709a, #fee140);
        }

        .meal-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .meal-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px;
            background: #f8fafc;
            border-radius: 12px;
            border-left: 4px solid transparent;
        }

        .breakfast-item {
            border-left-color: #fbbf24;
        }

        .lunch-item {
            border-left-color: #10b981;
        }

        .dinner-item {
            border-left-color: #8b5cf6;
        }

        .meal-name {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            color: #374151;
        }

        .meal-count {
            background: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 700;
            color: #4b5563;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .payment-status {
            text-align: center;
            padding: 20px;
        }

        .status-badge {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .status-pending {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            color: #92400e;
        }

        .status-paid {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
        }

        .notification-summary {
            text-align: center;
            padding: 20px;
        }

        .notification-count {
            font-size: 36px;
            font-weight: 700;
            color: #e53e3e;
            margin-bottom: 10px;
        }

        .btn {
            display: inline-block;
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .btn-warning {
            background: linear-gradient(135deg, #f093fb, #f5576c);
            color: white;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            color: white;
        }

        .btn-info {
            background: linear-gradient(135deg, #43e97b, #38f9d7);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }

        .quick-actions {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .section-title {
            color: #2d3748;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .section-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
        }

        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .action-card {
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .action-card:hover {
            border-color: #667eea;
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(102, 126, 234, 0.15);
        }

        .action-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin-bottom: 15px;
        }

        .booking-icon {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
        }

        .payment-action-icon {
            background: linear-gradient(135deg, #43e97b, #38f9d7);
        }

        .feedback-icon {
            background: linear-gradient(135deg, #fa709a, #fee140);
        }

        .inbox-icon {
            background: linear-gradient(135deg, #a8edea, #fed6e3);
        }

        .action-title {
            font-size: 16px;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 10px;
        }

        .action-description {
            font-size: 14px;
            color: #718096;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-10px) rotate(5deg); }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .dashboard-container > * {
            animation: fadeInUp 0.6s ease-out forwards;
        }

        .dashboard-container > *:nth-child(1) { animation-delay: 0.1s; }
        .dashboard-container > *:nth-child(2) { animation-delay: 0.2s; }
        .dashboard-container > *:nth-child(3) { animation-delay: 0.3s; }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 15px;
            }

            .welcome-section {
                padding: 30px 20px;
            }

            .welcome-greeting {
                font-size: 26px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .action-grid {
                grid-template-columns: 1fr;
            }

            .student-info {
                grid-template-columns: 1fr;
                text-align: center;
            }
        }

        /* Custom scrollbar for better aesthetics */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #5a67d8, #6b46c1);
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="dashboard-container">
        <div class="welcome-section">
            <div class="welcome-content">
                <h1 class="welcome-greeting">Welcome back, <?php echo htmlspecialchars($student['name']); ?>!</h1>
                <p class="welcome-subtitle">
                    <i class="fas fa-calendar-alt"></i>
                    Today is <?php echo date('l, F j, Y'); ?>
                </p>
                
                <div class="student-info">
                    <div class="info-item">
                        <div class="info-label">Student ID</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['roll_number']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['email']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Member Since</div>
                        <div class="info-value"><?php echo date('M Y', strtotime($student['created_at'])); ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card meal-card">
                <div class="stat-header">
                    <h3 class="stat-title">Meal Statistics</h3>
                    <div class="stat-icon meal-icon">
                        <i class="fas fa-utensils"></i>
                    </div>
                </div>
                <p style="color: #718096; margin-bottom: 20px; font-size: 14px;"><?php echo date('F Y'); ?></p>
                
                <div class="meal-list">
                    <div class="meal-item breakfast-item">
                        <div class="meal-name">
                            <i class="fas fa-coffee" style="color: #fbbf24;"></i>
                            Breakfast
                        </div>
                        <div class="meal-count"><?php echo $meal_stats['breakfast'] ?? 0; ?></div>
                    </div>
                    
                    <div class="meal-item lunch-item">
                        <div class="meal-name">
                            <i class="fas fa-sun" style="color: #10b981;"></i>
                            Lunch
                        </div>
                        <div class="meal-count"><?php echo $meal_stats['lunch'] ?? 0; ?></div>
                    </div>
                    
                    <div class="meal-item dinner-item">
                        <div class="meal-name">
                            <i class="fas fa-moon" style="color: #8b5cf6;"></i>
                            Dinner
                        </div>
                        <div class="meal-count"><?php echo $meal_stats['dinner'] ?? 0; ?></div>
                    </div>
                </div>
            </div>
            
            <div class="stat-card payment-card">
                <div class="stat-header">
                    <h3 class="stat-title">Payment Status</h3>
                    <div class="stat-icon payment-icon">
                        <i class="fas fa-credit-card"></i>
                    </div>
                </div>
                
                <div class="payment-status">
                    <div class="status-badge <?php echo (!$payment_status || $payment_status == 'pending') ? 'status-pending' : 'status-paid'; ?>">
                        <i class="fas <?php echo (!$payment_status || $payment_status == 'pending') ? 'fa-clock' : 'fa-check-circle'; ?>"></i>
                        <?php echo $payment_status ? ucfirst($payment_status) : 'Pending'; ?>
                    </div>
                    <p style="color: #718096; margin-bottom: 20px;">Last Month: <?php echo date('F Y', strtotime($prev_month)); ?></p>
                    
                    <?php if (!$payment_status || $payment_status == 'pending'): ?>
                        <a href="payment.php" class="btn btn-warning">
                            <i class="fas fa-wallet"></i> Pay Now
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="stat-card notification-card">
                <div class="stat-header">
                    <h3 class="stat-title">Notifications</h3>
                    <div class="stat-icon notification-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                </div>
                
                <div class="notification-summary">
                    <div class="notification-count"><?php echo $unread_notifications; ?></div>
                    <p style="color: #718096; margin-bottom: 20px;">
                        <?php echo $unread_notifications == 1 ? 'Unread notification' : 'Unread notifications'; ?>
                    </p>
                    <a href="inbox.php" class="btn btn-primary">
                        <i class="fas fa-envelope-open"></i> View Inbox
                    </a>
                </div>
            </div>
        </div>
        
        <div class="quick-actions">
            <h2 class="section-title">
                <div class="section-icon">
                    <i class="fas fa-bolt"></i>
                </div>
                Quick Actions
            </h2>
            
            <div class="action-grid">
                <div class="action-card">
                    <div class="action-icon booking-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <h3 class="action-title">Manage Bookings</h3>
                    <p class="action-description">Book or modify your daily meal preferences</p>
                    <a href="meal_booking.php" class="btn btn-primary">
                        <i class="fas fa-utensils"></i> Manage Meals
                    </a>
                </div>
                
                <div class="action-card">
                    <div class="action-icon payment-action-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <h3 class="action-title">Make Payment</h3>
                    <p class="action-description">Pay your monthly meal charges securely</p>
                    <a href="payment.php" class="btn btn-secondary">
                        <i class="fas fa-credit-card"></i> Pay Now
                    </a>
                </div>
                
                <div class="action-card">
                    <div class="action-icon feedback-icon">
                        <i class="fas fa-comment-dots"></i>
                    </div>
                    <h3 class="action-title">Submit Feedback</h3>
                    <p class="action-description">Share your thoughts about meal quality</p>
                    <a href="feedback.php" class="btn btn-info">
                        <i class="fas fa-star"></i> Give Feedback
                    </a>
                </div>
                
                <div class="action-card">
                    <div class="action-icon inbox-icon">
                        <i class="fas fa-inbox"></i>
                    </div>
                    <h3 class="action-title">View Messages</h3>
                    <p class="action-description">Check important announcements and updates</p>
                    <a href="inbox.php" class="btn btn-warning">
                        <i class="fas fa-envelope"></i> Open Inbox
                        <?php if ($unread_notifications > 0): ?>
                            <span style="background: #e53e3e; color: white; padding: 2px 8px; border-radius: 10px; font-size: 12px; margin-left: 8px;">
                                <?php echo $unread_notifications; ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>

    <script>
        // Add subtle animations and interactions
        document.addEventListener('DOMContentLoaded', function() {
            // Animate meal counts on load
            const mealCounts = document.querySelectorAll('.meal-count');
            mealCounts.forEach((count, index) => {
                const finalValue = parseInt(count.textContent);
                count.textContent = '0';
                
                setTimeout(() => {
                    let current = 0;
                    const increment = finalValue / 20;
                    const timer = setInterval(() => {
                        current += increment;
                        if (current >= finalValue) {
                            count.textContent = finalValue;
                            clearInterval(timer);
                        } else {
                            count.textContent = Math.floor(current);
                        }
                    }, 50);
                }, index * 200);
            });

            // Animate notification count
            const notificationCount = document.querySelector('.notification-count');
            if (notificationCount) {
                const finalValue = parseInt(notificationCount.textContent);
                notificationCount.textContent = '0';
                
                setTimeout(() => {
                    let current = 0;
                    const increment = finalValue / 15;
                    const timer = setInterval(() => {
                        current += increment;
                        if (current >= finalValue) {
                            notificationCount.textContent = finalValue;
                            clearInterval(timer);
                        } else {
                            notificationCount.textContent = Math.floor(current);
                        }
                    }, 80);
                }, 500);
            }
        });
    </script>
</body>
</html>
