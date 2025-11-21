<?php
session_start();
include '../includes/auth.php';
check_admin_auth();

include '../config/database.php';

// Get current prices
$current_prices = [];
try {
    $stmt = $pdo->query("
        SELECT mp1.* FROM meal_prices mp1
        JOIN (
            SELECT meal_type, MAX(effective_date) as max_date 
            FROM meal_prices 
            GROUP BY meal_type
        ) mp2 ON mp1.meal_type = mp2.meal_type AND mp1.effective_date = mp2.max_date
    ");
    $prices_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convert to key-value pairs for easier access
    foreach ($prices_data as $price) {
        $current_prices[$price['meal_type']] = $price;
    }
} catch(PDOException $e) {
    $error = "Failed to fetch meal prices: " . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $breakfast_price = $_POST['breakfast_price'];
    $lunch_price = $_POST['lunch_price'];
    $dinner_price = $_POST['dinner_price'];
    $effective_date = date('Y-m-d');
    
    try {
        $stmt = $pdo->prepare("INSERT INTO meal_prices (meal_type, price, effective_date) VALUES (?, ?, ?)");
        $updates_made = false;
        
        // Check and update breakfast if changed
        if (isset($current_prices['breakfast'])) {
            if ($breakfast_price != $current_prices['breakfast']['price']) {
                $stmt->execute(['breakfast', $breakfast_price, $effective_date]);
                $updates_made = true;
            }
        } else {
            // No current breakfast price, insert new one
            $stmt->execute(['breakfast', $breakfast_price, $effective_date]);
            $updates_made = true;
        }
        
        // Check and update lunch if changed
        if (isset($current_prices['lunch'])) {
            if ($lunch_price != $current_prices['lunch']['price']) {
                $stmt->execute(['lunch', $lunch_price, $effective_date]);
                $updates_made = true;
            }
        } else {
            // No current lunch price, insert new one
            $stmt->execute(['lunch', $lunch_price, $effective_date]);
            $updates_made = true;
        }
        
        // Check and update dinner if changed
        if (isset($current_prices['dinner'])) {
            if ($dinner_price != $current_prices['dinner']['price']) {
                $stmt->execute(['dinner', $dinner_price, $effective_date]);
                $updates_made = true;
            }
        } else {
            // No current dinner price, insert new one
            $stmt->execute(['dinner', $dinner_price, $effective_date]);
            $updates_made = true;
        }
        
        if ($updates_made) {
            $_SESSION['success'] = "Meal prices updated successfully!";
        } else {
            $_SESSION['success'] = "No changes detected in meal prices.";
        }
        
        header("Location: meal_prices.php");
        exit();
    } catch(PDOException $e) {
        $error = "Failed to update prices: " . $e->getMessage();
    }
}

// Get price history with created_at timestamp
$price_history = [];
try {
    $stmt = $pdo->query("
        SELECT meal_type, price, effective_date, created_at, id
        FROM meal_prices 
        ORDER BY effective_date DESC, created_at DESC, meal_type
    ");
    $price_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = "Failed to fetch price history: " . $e->getMessage();
}

// Find the latest entry for each meal type based on created_at timestamp
$latest_entries_per_type = [];
if (!empty($price_history)) {
    $meal_types = ['breakfast', 'lunch', 'dinner'];
    
    foreach ($meal_types as $meal_type) {
        $latest_entry = null;
        $latest_created_at = null;
        
        foreach ($price_history as $history) {
            if ($history['meal_type'] === $meal_type) {
                // Compare timestamps to find the most recent entry
                if ($latest_created_at === null || $history['created_at'] > $latest_created_at) {
                    $latest_created_at = $history['created_at'];
                    $latest_entry = $history['id']; // Store the ID of the latest entry
                }
            }
        }
        
        $latest_entries_per_type[$meal_type] = $latest_entry;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meal Prices - Meal Management System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
            --primary-color: #2c5aa0;
            --secondary-color: #3ab54a;
            --accent-color: #f7931e;
            --warning-color: #ff6b35;
            --light-color: #f8f9fa;
            --dark-color: #2c3e50;
            --gray-color: #6c757d;
            --border-radius: 16px;
            --box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4ecf7 100%);
            color: #333;
            line-height: 1.6;
            min-height: 100vh;
            padding-bottom: 40px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }
        
        h1 {
            color: var(--primary-color);
            text-align: center;
            margin-bottom: 40px;
            font-weight: 700;
            font-size: 2.8rem;
            position: relative;
            padding-bottom: 25px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }
        
        h1:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 150px;
            height: 5px;
            background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
            border-radius: 3px;
            box-shadow: 0 2px 5px rgba(44, 90, 160, 0.3);
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .card {
            background: white;
            border-radius: var(--border-radius);
            padding: 35px;
            box-shadow: var(--box-shadow);
            margin-bottom: 35px;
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
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 3px solid var(--light-color);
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
            flex-direction: column;
            gap: 25px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        label {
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
        
        input[type="number"] {
            padding: 14px 16px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 1.1rem;
            transition: var(--transition);
            background-color: white;
            font-family: inherit;
        }
        
        input[type="number"]:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(44, 90, 160, 0.2);
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 16px 32px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1.2rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            gap: 10px;
            box-shadow: 0 5px 15px rgba(44, 90, 160, 0.3);
            align-self: flex-start;
            margin-top: 10px;
        }
        
        .btn:hover {
            background-color: #1e4785;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(44, 90, 160, 0.4);
        }
        
        .btn:disabled {
            background-color: #cccccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        /* Enhanced Price History Table Styling */
        .price-history-container {
            width: 100%;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            margin-top: 25px;
            background: white;
            border: 1px solid #eaeaea;
        }
        
        .price-history-table {
            width: 100%;
            border-collapse: collapse;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .price-history-table thead {
            background: linear-gradient(135deg, var(--primary-color), #1a3a6c);
            color: white;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 700;
            font-size: 0.95rem;
        }
        
        .price-history-table th {
            padding: 18px 20px;
            text-align: left;
            position: sticky;
            top: 0;
            z-index: 10;
            background: linear-gradient(135deg, var(--primary-color), #1a3a6c);
        }
        
        .price-history-table th:first-child {
            border-top-left-radius: var(--border-radius);
        }
        
        .price-history-table th:last-child {
            border-top-right-radius: var(--border-radius);
        }
        
        .price-history-table tbody tr {
            transition: all 0.3s ease;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .price-history-table tbody tr:nth-child(even) {
            background-color: #fafafa;
        }
        
        .price-history-table tbody tr:hover {
            background: #f8f9fa;
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .price-history-table td {
            padding: 16px 20px;
            font-size: 1rem;
            font-weight: 500;
            vertical-align: middle;
        }
        
        /* Improved Meal Type Styling */
        .meal-type {
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 25px;
            display: inline-block;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }
        
        .meal-type.breakfast {
            background-color: #fff3cd;
            color: #856404;
            border-color: #ffeaa7;
        }
        
        .meal-type.lunch {
            background-color: #d1ecf1;
            color: #0c5460;
            border-color: #bee5eb;
        }
        
        .meal-type.dinner {
            background-color: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
        }
        
        .meal-type:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }
        
        /* Price Styling */
        .price-amount {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .currency-symbol {
            color: var(--primary-color);
            font-size: 1.4rem;
            font-weight: 600;
        }
        
        /* Latest Badge - Only shown for the most recent price per meal type based on created_at */
        .latest-badge {
            background: linear-gradient(135deg, #28a745, #218838);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            animation: pulse 2s infinite;
            box-shadow: 0 3px 6px rgba(40, 167, 69, 0.3);
        }
        
        @keyframes pulse {
            0% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.8; transform: scale(1.05); }
            100% { opacity: 1; transform: scale(1); }
        }
        
        /* Date Styling */
        .effective-date {
            font-size: 0.95rem;
            color: var(--gray-color);
            background: #f8f9fa;
            padding: 10px 16px;
            border-radius: 12px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid #e9ecef;
            transition: all 0.3s ease;
        }
        
        .effective-date:hover {
            background: #e9ecef;
            transform: translateY(-2px);
            box-shadow: 0 3px 6px rgba(0, 0, 0, 0.1);
        }
        
        .date-icon {
            font-size: 1rem;
            color: var(--primary-color);
        }
        
        /* Time indicator for same-day entries */
        .time-indicator {
            font-size: 0.7rem;
            color: var(--gray-color);
            margin-left: 5px;
            font-style: italic;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--gray-color);
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #e9ecef;
            margin-bottom: 20px;
            display: block;
        }
        
        .empty-state p {
            font-size: 1.2rem;
            font-weight: 500;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }
            
            h1 {
                font-size: 2.2rem;
            }
            
            .card {
                padding: 25px;
            }
            
            h2 {
                font-size: 1.5rem;
            }
            
            input[type="number"] {
                padding: 12px 15px;
                font-size: 1rem;
            }
            
            .btn {
                padding: 14px 25px;
                font-size: 1.1rem;
            }
            
            .price-history-table th,
            .price-history-table td {
                padding: 12px 15px;
                font-size: 0.9rem;
            }
            
            .price-amount {
                font-size: 1.1rem;
            }
            
            .meal-type {
                padding: 6px 12px;
                font-size: 0.85rem;
            }
        }
        
        @media (max-width: 480px) {
            h1 {
                font-size: 1.8rem;
            }
            
            .card {
                padding: 20px;
            }
            
            .price-history-table thead {
                display: none;
            }
            
            .price-history-table tbody tr {
                display: block;
                margin-bottom: 15px;
                border-radius: 12px;
                box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
                background: white;
                border: 1px solid #eaeaea;
            }
            
            .price-history-table tbody tr:nth-child(even) {
                background: white;
            }
            
            .price-history-table tbody tr:hover {
                transform: none;
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            }
            
            .price-history-table td {
                display: block;
                padding: 15px;
                position: relative;
                border-bottom: none;
            }
            
            .price-history-table td:before {
                content: attr(data-label);
                font-weight: 600;
                display: block;
                margin-bottom: 8px;
                color: var(--dark-color);
                font-size: 0.95rem;
                padding-bottom: 5px;
                border-bottom: 1px solid #eee;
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
        <h1>Meal Prices Management</h1>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <i>✅</i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <i>❌</i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <h2><i>💰</i> Current Prices</h2>
            <form method="POST" action="" class="form-container" id="priceForm">
                <div class="form-group">
                    <label for="breakfast_price"><i>🌅</i> Breakfast Price:</label>
                    <input type="number" step="0.01" id="breakfast_price" name="breakfast_price" 
                           value="<?php echo isset($current_prices['breakfast']['price']) ? $current_prices['breakfast']['price'] : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="lunch_price"><i>☀️</i> Lunch Price:</label>
                    <input type="number" step="0.01" id="lunch_price" name="lunch_price" 
                           value="<?php echo isset($current_prices['lunch']['price']) ? $current_prices['lunch']['price'] : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="dinner_price"><i>🌙</i> Dinner Price:</label>
                    <input type="number" step="0.01" id="dinner_price" name="dinner_price" 
                           value="<?php echo isset($current_prices['dinner']['price']) ? $current_prices['dinner']['price'] : ''; ?>" required>
                </div>
                
                <button type="submit" class="btn" id="updateBtn">
                    <i>🔄</i> Update Prices
                </button>
            </form>
        </div>
        
        <div class="card">
            <h2><i>📊</i> Price History</h2>
            
            <?php if (count($price_history) > 0): ?>
                <div class="price-history-container">
                    <table class="price-history-table">
                        <thead>
                            <tr>
                                <th>Meal Type</th>
                                <th>Price</th>
                                <th>Effective Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($price_history as $history): ?>
                                <tr>
                                    <td data-label="Meal Type">
                                        <span class="meal-type <?php echo $history['meal_type']; ?>">
                                            <?php echo ucfirst($history['meal_type']); ?>
                                        </span>
                                    </td>
                                    <td data-label="Price">
                                        <div class="price-amount">
                                            <span class="currency-symbol">৳</span>
                                            <span><?php echo $history['price']; ?></span>
                                            <?php 
                                            // Show "Latest" badge only for the most recent entry of each meal type based on created_at
                                            if (isset($latest_entries_per_type[$history['meal_type']]) && 
                                                $history['id'] == $latest_entries_per_type[$history['meal_type']]): ?>
                                                <span class="latest-badge">
                                                    <span>⭐</span> Latest
                                                </span>
                                            <?php endif; ?>
                                            <!-- Show time for entries on the same day for better clarity -->
                                            <span class="time-indicator">
                                                (<?php echo date('H:i', strtotime($history['created_at'])); ?>)
                                            </span>
                                        </div>
                                    </td>
                                    <td data-label="Effective Date">
                                        <span class="effective-date">
                                            <span class="date-icon">📅</span>
                                            <?php echo date('M j, Y', strtotime($history['effective_date'])); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i>📊</i>
                    <p>No price history available.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('priceForm');
        const updateBtn = document.getElementById('updateBtn');
        const breakfastInput = document.getElementById('breakfast_price');
        const lunchInput = document.getElementById('lunch_price');
        const dinnerInput = document.getElementById('dinner_price');
        
        // Function to check if any price has changed
        function checkForChanges() {
            let hasChanges = false;
            
            // Get current values from inputs
            const breakfastValue = breakfastInput.value;
            const lunchValue = lunchInput.value;
            const dinnerValue = dinnerInput.value;
            
            // Compare with original values (from PHP)
            <?php if (isset($current_prices['breakfast']['price'])): ?>
                if (parseFloat(breakfastValue) !== <?php echo $current_prices['breakfast']['price']; ?>) {
                    hasChanges = true;
                }
            <?php else: ?>
                if (breakfastValue !== '') {
                    hasChanges = true;
                }
            <?php endif; ?>
            
            <?php if (isset($current_prices['lunch']['price'])): ?>
                if (parseFloat(lunchValue) !== <?php echo $current_prices['lunch']['price']; ?>) {
                    hasChanges = true;
                }
            <?php else: ?>
                if (lunchValue !== '') {
                    hasChanges = true;
                }
            <?php endif; ?>
            
            <?php if (isset($current_prices['dinner']['price'])): ?>
                if (parseFloat(dinnerValue) !== <?php echo $current_prices['dinner']['price']; ?>) {
                    hasChanges = true;
                }
            <?php else: ?>
                if (dinnerValue !== '') {
                    hasChanges = true;
                }
            <?php endif; ?>
            
            // Enable/disable button based on changes
            updateBtn.disabled = !hasChanges;
        }
        
        // Add event listeners to inputs
        breakfastInput.addEventListener('input', checkForChanges);
        lunchInput.addEventListener('input', checkForChanges);
        dinnerInput.addEventListener('input', checkForChanges);
        
        // Initial check
        checkForChanges();
    });
    </script>
</body>
</html>
