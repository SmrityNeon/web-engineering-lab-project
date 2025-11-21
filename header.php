<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meal Management System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
        }

        header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 50%, #4a69bd 100%);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(10px);
        }

        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 70px;
        }

        .logo-section {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo-icon {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .logo-text h1 {
            color: white;
            font-size: 24px;
            font-weight: 700;
            margin: 0;
        }

        .logo-text .tagline {
            color: rgba(255, 255, 255, 0.8);
            font-size: 12px;
            font-weight: 400;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .main-nav {
            display: flex;
            align-items: center;
        }

        .nav-list {
            display: flex;
            list-style: none;
            align-items: center;
            gap: 5px;
        }

        .nav-item {
            position: relative;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 18px;
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            border-radius: 10px;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .nav-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transition: left 0.5s ease;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            transform: translateY(-1px);
        }

        .nav-link:hover::before {
            left: 100%;
        }

        .nav-link i {
            font-size: 16px;
        }

        /* User type specific styling */
        .student-nav .nav-link:hover {
            background: rgba(102, 126, 234, 0.2);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.1);
        }

        .admin-nav .nav-link:hover {
            background: rgba(231, 76, 60, 0.2);
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.1);
        }

        .guest-nav .nav-link:hover {
            background: rgba(52, 152, 219, 0.2);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.1);
        }

        .logout-link {
            background: rgba(231, 76, 60, 0.1) !important;
            border: 1px solid rgba(231, 76, 60, 0.3);
        }

        .logout-link:hover {
            background: rgba(231, 76, 60, 0.2) !important;
            border-color: rgba(231, 76, 60, 0.5);
        }

        /* User status indicator */
        .user-status {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 15px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            margin-right: 20px;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.9);
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        .student-status .status-dot {
            background: #4facfe;
        }

        .admin-status .status-dot {
            background: #e74c3c;
        }

        /* Mobile menu toggle */
        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            padding: 10px;
        }

        @media (max-width: 768px) {
            .header-container {
                padding: 0 15px;
                min-height: 60px;
            }

            .logo-text h1 {
                font-size: 20px;
            }

            .logo-icon {
                width: 40px;
                height: 40px;
                font-size: 18px;
            }

            .mobile-toggle {
                display: block;
            }

            .main-nav {
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: #2c3e50;
                border-top: 1px solid rgba(255, 255, 255, 0.1);
                transform: translateY(-100%);
                opacity: 0;
                visibility: hidden;
                transition: all 0.3s ease;
            }

            .main-nav.active {
                transform: translateY(0);
                opacity: 1;
                visibility: visible;
            }

            .nav-list {
                flex-direction: column;
                padding: 20px;
                gap: 10px;
            }

            .nav-link {
                width: 100%;
                justify-content: flex-start;
                padding: 15px 20px;
                border-radius: 8px;
            }

            .user-status {
                margin: 0 0 15px 0;
                align-self: flex-start;
            }
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        /* Notification badge for mobile */
        .nav-link .notification-badge {
            background: #e74c3c;
            color: white;
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 10px;
            margin-left: 5px;
            min-width: 18px;
            text-align: center;
        }
    </style>
</head>
<body>
    <header>
        <div class="header-container">
            <div class="logo-section">
                <div class="logo-icon">
                    <i class="fas fa-utensils"></i>
                </div>
                <div class="logo-text">
                    <h1>MealManager</h1>
                    <div class="tagline">Smart Dining Solutions</div>
                </div>
            </div>

            <?php if (isset($_SESSION['student_id']) || isset($_SESSION['admin_id'])): ?>
                <div class="user-status <?php echo isset($_SESSION['student_id']) ? 'student-status' : 'admin-status'; ?>">
                    <div class="status-dot"></div>
                    <?php if (isset($_SESSION['student_id'])): ?>
                        <span>Student Portal</span>
                    <?php else: ?>
                        <span>Admin Portal</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <button class="mobile-toggle" onclick="toggleMobileMenu()">
                <i class="fas fa-bars"></i>
            </button>

            <nav class="main-nav <?php 
                if (isset($_SESSION['student_id'])) echo 'student-nav';
                elseif (isset($_SESSION['admin_id'])) echo 'admin-nav';
                else echo 'guest-nav';
            ?>">
                <ul class="nav-list">
                    <?php if (isset($_SESSION['student_id'])): ?>
                        <li class="nav-item">
                            <a href="../student/dashboard.php" class="nav-link">
                                <i class="fas fa-tachometer-alt"></i>
                                Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../student/meal_booking.php" class="nav-link">
                                <i class="fas fa-calendar-check"></i>
                                Meal Booking
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../student/payment.php" class="nav-link">
                                <i class="fas fa-credit-card"></i>
                                Payments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../student/feedback.php" class="nav-link">
                                <i class="fas fa-comment-dots"></i>
                                Feedback
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../student/inbox.php" class="nav-link">
                                <i class="fas fa-inbox"></i>
                                Inbox
                                <?php if (isset($unread_notifications) && $unread_notifications > 0): ?>
                                    <span class="notification-badge"><?php echo $unread_notifications; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../student/logout.php" class="nav-link logout-link">
                                <i class="fas fa-sign-out-alt"></i>
                                Logout
                            </a>
                        </li>
                    <?php elseif (isset($_SESSION['admin_id'])): ?>
                        <li class="nav-item">
                            <a href="dashboard.php" class="nav-link">
                                <i class="fas fa-tachometer-alt"></i>
                                Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="student_management.php" class="nav-link">
                                <i class="fas fa-users"></i>
                                Students
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="approve_payments.php" class="nav-link">
                                <i class="fas fa-check-circle"></i>
                                Payments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="meal_prices.php" class="nav-link">
                                <i class="fas fa-dollar-sign"></i>
                                Meal Prices
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="feedback.php" class="nav-link">
                                <i class="fas fa-star"></i>
                                Feedback
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="notifications.php" class="nav-link">
                                <i class="fas fa-bell"></i>
                                Notifications
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="billing.php" class="nav-link">
                                <i class="fas fa-chart-bar"></i>
                                Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="logout.php" class="nav-link logout-link">
                                <i class="fas fa-shield-alt"></i>
                                Logout
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a href="../student/login.php" class="nav-link">
                                <i class="fas fa-user"></i>
                                Student Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="login.php" class="nav-link">
                                <i class="fas fa-user-shield"></i>
                                Admin Login
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <script>
        function toggleMobileMenu() {
            const nav = document.querySelector('.main-nav');
            const toggle = document.querySelector('.mobile-toggle i');
            
            nav.classList.toggle('active');
            
            if (nav.classList.contains('active')) {
                toggle.className = 'fas fa-times';
            } else {
                toggle.className = 'fas fa-bars';
            }
        }

        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const nav = document.querySelector('.main-nav');
            const toggle = document.querySelector('.mobile-toggle');
            const header = document.querySelector('header');
            
            if (!header.contains(event.target) && nav.classList.contains('active')) {
                nav.classList.remove('active');
                toggle.querySelector('i').className = 'fas fa-bars';
            }
        });

        // Add active state to current page
        document.addEventListener('DOMContentLoaded', function() {
            const currentPath = window.location.pathname;
            const navLinks = document.querySelectorAll('.nav-link');
            
            navLinks.forEach(link => {
                if (link.getAttribute('href') && currentPath.includes(link.getAttribute('href'))) {
                    link.style.background = 'rgba(255, 255, 255, 0.2)';
                    link.style.boxShadow = '0 2px 10px rgba(255, 255, 255, 0.1)';
                }
            });
        });
    </script>
    <main>
