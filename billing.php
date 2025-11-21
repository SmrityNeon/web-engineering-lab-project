<?php
include '../includes/auth.php';
check_admin_auth();

include '../config/database.php';

// Set timezone to GMT+6 (Bangladesh)
date_default_timezone_set('Asia/Dhaka');

// Get current month and year
$current_month = date('Y-m');
$prev_month = date('Y-m', strtotime('-1 month'));

// Handle report generation
$selected_month = isset($_GET['month']) ? $_GET['month'] : $prev_month;

// Get meal prices for the selected month
$stmt = $pdo->prepare("
    SELECT meal_type, price FROM meal_prices mp1
    WHERE mp1.effective_date = (
        SELECT MAX(mp2.effective_date) 
        FROM meal_prices mp2 
        WHERE mp2.meal_type = mp1.meal_type 
        AND mp2.effective_date <= ?
    )
    ORDER BY FIELD(meal_type, 'breakfast', 'lunch', 'dinner')
");
$last_day_of_month = date('Y-m-t', strtotime($selected_month . '-01'));
$stmt->execute([$last_day_of_month]);
$price_results = $stmt->fetchAll();

// Convert to associative array for easier access
$prices = [];
foreach ($price_results as $row) {
    $prices[$row['meal_type']] = $row['price'];
}

// Set default prices if not found
$breakfast_price = $prices['breakfast'] ?? 0;
$lunch_price = $prices['lunch'] ?? 0;
$dinner_price = $prices['dinner'] ?? 0;

// Get all students with their meal counts and amounts due
$stmt = $pdo->prepare("
    SELECT 
        s.id, 
        s.name, 
        s.roll_number, 
        s.email,
        COALESCE(SUM(CASE WHEN mb.meal_type = 'breakfast' AND mb.status = 'ON' THEN 1 ELSE 0 END), 0) as breakfast_count,
        COALESCE(SUM(CASE WHEN mb.meal_type = 'lunch' AND mb.status = 'ON' THEN 1 ELSE 0 END), 0) as lunch_count,
        COALESCE(SUM(CASE WHEN mb.meal_type = 'dinner' AND mb.status = 'ON' THEN 1 ELSE 0 END), 0) as dinner_count,
        COALESCE(SUM(CASE WHEN mb.status = 'ON' THEN 1 ELSE 0 END), 0) as total_meals,
        (
            COALESCE(SUM(CASE WHEN mb.meal_type = 'breakfast' AND mb.status = 'ON' THEN 1 ELSE 0 END), 0) * ?
            + COALESCE(SUM(CASE WHEN mb.meal_type = 'lunch' AND mb.status = 'ON' THEN 1 ELSE 0 END), 0) * ?
            + COALESCE(SUM(CASE WHEN mb.meal_type = 'dinner' AND mb.status = 'ON' THEN 1 ELSE 0 END), 0) * ?
        ) as total_amount,
        MAX(CASE WHEN p.status = 'approved' THEN 'approved' ELSE 'pending' END) as payment_status
    FROM students s
    LEFT JOIN meal_bookings mb ON s.id = mb.student_id 
        AND DATE_FORMAT(mb.booking_date, '%Y-%m') = ?
    LEFT JOIN payments p ON s.id = p.student_id 
        AND p.month_year = ? 
        AND p.status = 'approved'
    WHERE s.is_active = 1
    GROUP BY s.id, s.name, s.roll_number, s.email
    ORDER BY s.name
");
$stmt->execute([
    $breakfast_price,
    $lunch_price,
    $dinner_price,
    $selected_month,
    $selected_month
]);
$billing_data = $stmt->fetchAll();

// Calculate totals
$total_breakfast = 0;
$total_lunch = 0;
$total_dinner = 0;
$total_amount = 0;

foreach ($billing_data as $data) {
    $total_breakfast += $data['breakfast_count'];
    $total_lunch += $data['lunch_count'];
    $total_dinner += $data['dinner_count'];
    $total_amount += $data['total_amount'];
}

// Function to format amount with Bangla Taka sign
function format_taka($amount) {
    return '৳' . number_format($amount, 2);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing & Reports - Meal Management System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
            --primary-color: #2c5aa0; /* Deep blue */
            --secondary-color: #3ab54a; /* Green */
            --accent-color: #f7931e; /* Orange */
            --warning-color: #ff6b35; /* Red-orange */
            --light-color: #f8f9fa;
            --dark-color: #2c3e50;
            --gray-color: #6c757d;
            --light-blue: #e3f2fd;
            --border-radius: 12px;
            --box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8eb 100%);
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* Header Styling */
        h1 {
            color: var(--primary-color);
            text-align: center;
            margin-bottom: 40px;
            font-weight: 700;
            font-size: 2.8rem;
            position: relative;
            padding-bottom: 20px;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.1);
        }
        
        h1:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 120px;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
            border-radius: 2px;
        }
        
        /* Flexbox Card Layout */
        .dashboard-container {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }
        
        .card {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(0, 0, 0, 0.12);
        }
        
        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: linear-gradient(to bottom, var(--primary-color), var(--accent-color));
        }
        
        h2 {
            color: var(--dark-color);
            margin-top: 0;
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        h2 i {
            color: var(--primary-color);
        }
        
        /* Form Styling with Flexbox */
        .form-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            align-items: end;
            margin-bottom: 20px;
        }
        
        .form-group {
            flex: 1;
            min-width: 250px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-color);
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        label i {
            color: var(--primary-color);
        }
        
        input[type="month"] {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 1.1rem;
            transition: var(--transition);
            background-color: white;
            font-family: inherit;
        }
        
        input[type="month"]:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(44, 90, 160, 0.2);
        }
        
        /* Button Styling */
        .btn-container {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 14px 28px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            gap: 8px;
            box-shadow: 0 3px 8px rgba(44, 90, 160, 0.3);
        }
        
        .btn:hover {
            background-color: #1e4785;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(44, 90, 160, 0.4);
        }
        
        .btn-secondary {
            background-color: var(--secondary-color);
            box-shadow: 0 3px 8px rgba(58, 181, 74, 0.3);
        }
        
        .btn-secondary:hover {
            background-color: #2e913d;
            box-shadow: 0 5px 15px rgba(58, 181, 74, 0.4);
        }
        
        .btn-warning {
            background-color: var(--accent-color);
            box-shadow: 0 3px 8px rgba(247, 147, 30, 0.3);
        }
        
        .btn-warning:hover {
            background-color: #d67e15;
            box-shadow: 0 5px 15px rgba(247, 147, 30, 0.4);
        }
        
        /* Price Info Section */
        .price-info {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            padding: 25px;
            border-radius: var(--border-radius);
            margin-bottom: 30px;
            border: 1px solid #90caf9;
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            align-items: center;
        }
        
        .price-item {
            flex: 1;
            min-width: 200px;
            background: rgba(255, 255, 255, 0.7);
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.08);
            transition: var(--transition);
        }
        
        .price-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 12px rgba(0, 0, 0, 0.12);
        }
        
        .price-item h4 {
            color: var(--primary-color);
            margin-bottom: 8px;
            font-size: 1.2rem;
        }
        
        .price-item p {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--dark-color);
        }
        
        /* Summary Section with Flexbox */
        .report-summary {
            background: linear-gradient(135deg, var(--primary-color) 0%, #1a3a6c 100%);
            color: white;
            padding: 30px;
            border-radius: var(--border-radius);
            margin-bottom: 40px;
            box-shadow: var(--box-shadow);
            display: flex;
            flex-wrap: wrap;
            gap: 25px;
            align-items: stretch;
        }
        
        .summary-item {
            flex: 1;
            min-width: 200px;
            background: rgba(255, 255, 255, 0.15);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }
        
        .summary-item:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.2);
        }
        
        .summary-item h3 {
            font-size: 1.4rem;
            margin-bottom: 15px;
            color: #fff;
            font-weight: 600;
        }
        
        .summary-value {
            font-size: 2rem;
            font-weight: 700;
            margin: 10px 0;
            color: #fff;
        }
        
        .summary-label {
            font-size: 1rem;
            opacity: 0.9;
            margin-top: 5px;
        }
        
        .total-amount {
            background: rgba(255, 255, 255, 0.25) !important;
            border: 2px solid rgba(255, 255, 255, 0.3) !important;
        }
        
        /* Table Styling */
        .table-container {
            width: 100%;
            overflow-x: auto;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin: 30px 0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
        }
        
        th, td {
            padding: 16px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background: linear-gradient(135deg, var(--primary-color) 0%, #1a3a6c 100%);
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
            position: sticky;
            top: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        tr:nth-child(even) {
            background-color: #fafafa;
        }
        
        tr:hover {
            background-color: #e3f2fd;
            transition: var(--transition);
        }
        
        /* Status Badges */
        .status-badge {
            padding: 6px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.95rem;
            text-align: center;
            display: inline-block;
            min-width: 80px;
        }
        
        .status-approved {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        /* Export Section */
        .export-section {
            margin-top: 40px;
            padding: 30px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: var(--border-radius);
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
        }
        
        .export-section h3 {
            color: var(--dark-color);
            margin-bottom: 15px;
        }
        
        /* Responsive Design */
        @media (max-width: 992px) {
            .container {
                padding: 15px;
            }
            
            h1 {
                font-size: 2.2rem;
            }
            
            .card {
                padding: 25px;
            }
        }
        
        @media (max-width: 768px) {
            .form-container {
                flex-direction: column;
            }
            
            .btn-container {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            th, td {
                padding: 12px 10px;
                font-size: 0.95rem;
            }
            
            .summary-item {
                min-width: 100%;
            }
        }
        
        @media (max-width: 480px) {
            h1 {
                font-size: 1.8rem;
            }
            
            h2 {
                font-size: 1.5rem;
            }
            
            .card {
                padding: 20px;
            }
        }
        
        /* Animation */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .card {
            animation: fadeInUp 0.6s ease forwards;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <h1>মাসিক বিলিং ও রিপোর্ট</h1>
        
        <div class="dashboard-container">
            <div class="card">
                <h2>মাসিক রিপোর্ট তৈরি করুন</h2>
                <form method="GET" action="" class="form-container">
                    <div class="form-group">
                        <label for="month">
                            <i>📅</i> মাস নির্বাচন করুন:
                        </label>
                        <input type="month" id="month" name="month" value="<?php echo htmlspecialchars($selected_month); ?>" required>
                    </div>
                    <div class="btn-container">
                        <button type="submit" class="btn">
                            <i>📊</i> রিপোর্ট তৈরি করুন
                        </button>
                    </div>
                </form>
            </div>
            
            <?php if (count($billing_data) > 0): ?>
                <div class="card">
                    <h2><?php echo htmlspecialchars(date('F Y', strtotime($selected_month . '-01'))); ?> এর জন্য বিলিং রিপোর্ট</h2>
                    
                    <!-- Display current prices being used -->
                    <div class="price-info">
                        <div class="price-item">
                            <h4>সকালের নাস্তা</h4>
                            <p><?php echo format_taka($breakfast_price); ?></p>
                            <div class="summary-label">প্রতি মিল</div>
                        </div>
                        <div class="price-item">
                            <h4>দুপুরের খাবার</h4>
                            <p><?php echo format_taka($lunch_price); ?></p>
                            <div class="summary-label">প্রতি মিল</div>
                        </div>
                        <div class="price-item">
                            <h4>রাতের খাবার</h4>
                            <p><?php echo format_taka($dinner_price); ?></p>
                            <div class="summary-label">প্রতি মিল</div>
                        </div>
                    </div>
                    
                    <!-- Monthly Summary with Flexbox -->
                    <div class="report-summary">
                        <div class="summary-item">
                            <h3>সকালের নাস্তা</h3>
                            <div class="summary-value"><?php echo $total_breakfast; ?></div>
                            <div class="summary-label"><?php echo format_taka($total_breakfast * $breakfast_price); ?></div>
                        </div>
                        <div class="summary-item">
                            <h3>দুপুরের খাবার</h3>
                            <div class="summary-value"><?php echo $total_lunch; ?></div>
                            <div class="summary-label"><?php echo format_taka($total_lunch * $lunch_price); ?></div>
                        </div>
                        <div class="summary-item">
                            <h3>রাতের খাবার</h3>
                            <div class="summary-value"><?php echo $total_dinner; ?></div>
                            <div class="summary-label"><?php echo format_taka($total_dinner * $dinner_price); ?></div>
                        </div>
                        <div class="summary-item total-amount">
                            <h3>মোট টাকা</h3>
                            <div class="summary-value"><?php echo format_taka($total_amount); ?></div>
                            <div class="summary-label">সকল শিক্ষার্থী</div>
                        </div>
                    </div>
                    
                    <!-- Table Container -->
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>শিক্ষার্থীর নাম</th>
                                    <th>রোল নম্বর</th>
                                    <th>সকালের নাস্তা</th>
                                    <th>দুপুরের খাবার</th>
                                    <th>রাতের খাবার</th>
                                    <th>মোট মিল</th>
                                    <th>বকেয়া টাকা</th>
                                    <th>পেমেন্ট স্ট্যাটাস</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($billing_data as $data): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($data['name']); ?></td>
                                        <td><?php echo htmlspecialchars($data['roll_number']); ?></td>
                                        <td><?php echo $data['breakfast_count']; ?></td>
                                        <td><?php echo $data['lunch_count']; ?></td>
                                        <td><?php echo $data['dinner_count']; ?></td>
                                        <td><?php echo $data['total_meals']; ?></td>
                                        <td><?php echo format_taka($data['total_amount']); ?></td>
                                        <td>
                                            <?php if ($data['payment_status'] == 'approved'): ?>
                                                <span class="status-badge status-approved">পরিশোধিত</span>
                                            <?php else: ?>
                                                <span class="status-badge status-pending">বকেয়া</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Export Section -->
                    <div class="export-section">
                        <h3>রিপোর্ট এক্সপোর্ট করুন</h3>
                        <div class="btn-container">
                            <a href="export_report.php?month=<?php echo urlencode($selected_month); ?>" class="btn btn-secondary">
                                <i>📥</i> CSV হিসাবে ডাউনলোড করুন
                            </a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <h2><?php echo htmlspecialchars(date('F Y', strtotime($selected_month . '-01'))); ?> এর জন্য কোন ডাটা পাওয়া যায়নি</h2>
                    <p>এই মাসের জন্য কোন মিল বুকিং বা শিক্ষার্থী রেকর্ড করা হয়নি।</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>
