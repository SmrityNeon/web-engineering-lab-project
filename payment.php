<?php
include '../includes/auth.php';
check_student_auth();

include '../config/database.php';
include '../includes/functions.php';

$student_id = $_SESSION['student_id'];

// Get current meal prices
$prices = get_current_meal_prices($pdo);

// Get previous month
$previous_month = date('Y-m', strtotime('-1 month'));

// Calculate meal breakdown for previous month
$meal_breakdown = calculate_meal_breakdown($student_id, $previous_month, $pdo);
$amount_due = $meal_breakdown['total_amount'];

// Check if already paid
$stmt = $pdo->prepare("
    SELECT status FROM payments 
    WHERE student_id = ? AND month_year = ?
");
$stmt->execute([$student_id, $previous_month]);
$payment_status = $stmt->fetchColumn();

// If amount due is 0 and no payment record exists, create an automatic approved payment
if ($amount_due == 0 && !$payment_status) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO payments (student_id, month_year, amount, transaction_id, status, approved_at) 
            VALUES (?, ?, ?, 'AUTO-PAID', 'approved', NOW())
        ");
        $stmt->execute([$student_id, $previous_month, $amount_due]);
        
        // Refresh payment status
        $payment_status = 'approved';
    } catch(PDOException $e) {
        $error = "Failed to create automatic payment: " . $e->getMessage();
    }
}

// Handle payment submission for non-zero amounts
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$payment_status && $amount_due > 0) {
    $transaction_id = sanitize_input($_POST['transaction_id']);
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO payments (student_id, month_year, amount, transaction_id) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$student_id, $previous_month, $amount_due, $transaction_id]);
        
        $_SESSION['success'] = "Payment submitted successfully! Waiting for approval.";
        header("Location: payment.php");
        exit();
    } catch(PDOException $e) {
        $error = "Failed to submit payment: " . $e->getMessage();
    }
}

// Get payment history
$stmt = $pdo->prepare("
    SELECT * FROM payments 
    WHERE student_id = ? 
    ORDER BY submitted_at DESC
");
$stmt->execute([$student_id]);
$payment_history = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - Meal Management System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .payment-summary {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            padding: 25px;
            margin-bottom: 25px;
        }
        
        .meal-breakdown {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }
        
        .meal-item {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
        }
        
        .meal-icon {
            font-size: 24px;
            margin-bottom: 10px;
        }
        
        .meal-count {
            font-size: 18px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .meal-price {
            color: #7f8c8d;
            font-size: 14px;
        }
        
        .meal-total {
            font-weight: 600;
            color: #27ae60;
            margin-top: 5px;
        }
        
        .total-amount {
            background: linear-gradient(135deg, #3498db, #2c3e50);
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            margin-top: 20px;
        }
        
        .total-label {
            font-size: 16px;
            margin-bottom: 5px;
        }
        
        .total-value {
            font-size: 28px;
            font-weight: bold;
        }
        
        .payment-form {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            padding: 25px;
            margin-bottom: 25px;
        }
        
        .amount-display {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            text-align: center;
            margin-bottom: 20px;
            font-size: 18px;
            font-weight: 600;
        }
        
        .transaction-form {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 15px;
            align-items: end;
        }
        
        .zero-balance {
            background: linear-gradient(135deg, #27ae60, #229954);
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            margin-top: 20px;
        }
        
        @media (max-width: 768px) {
            .transaction-form {
                grid-template-columns: 1fr;
            }
            
            .meal-breakdown {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <h1>Payment</h1>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="payment-summary">
            <h2>Bill for <?php echo date('F Y', strtotime($previous_month . '-01')); ?></h2>
            
            <?php if ($payment_status): ?>
                <div class="alert alert-success">
                    <p>Your payment for <?php echo date('F Y', strtotime($previous_month . '-01')); ?> has been <?php echo $payment_status; ?>.</p>
                    <p>Amount: <strong><?php echo format_currency($amount_due); ?></strong></p>
                    <?php if ($amount_due == 0): ?>
                        <p>No payment was required as you had no meals booked for this period.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="meal-breakdown">
                    <div class="meal-item">
                        <div class="meal-icon">🍳</div>
                        <div class="meal-count"><?php echo $meal_breakdown['breakfast_count']; ?> Breakfasts</div>
                        <div class="meal-price"><?php echo format_currency($meal_breakdown['breakfast_price']); ?> each</div>
                        <div class="meal-total"><?php echo format_currency($meal_breakdown['breakfast_total']); ?></div>
                    </div>
                    
                    <div class="meal-item">
                        <div class="meal-icon">🍲</div>
                        <div class="meal-count"><?php echo $meal_breakdown['lunch_count']; ?> Lunches</div>
                        <div class="meal-price"><?php echo format_currency($meal_breakdown['lunch_price']); ?> each</div>
                        <div class="meal-total"><?php echo format_currency($meal_breakdown['lunch_total']); ?></div>
                    </div>
                    
                    <div class="meal-item">
                        <div class="meal-icon">🍽️</div>
                        <div class="meal-count"><?php echo $meal_breakdown['dinner_count']; ?> Dinners</div>
                        <div class="meal-price"><?php echo format_currency($meal_breakdown['dinner_price']); ?> each</div>
                        <div class="meal-total"><?php echo format_currency($meal_breakdown['dinner_total']); ?></div>
                    </div>
                </div>
                
                <?php if ($amount_due > 0): ?>
                    <div class="total-amount">
                        <div class="total-label">Total Amount Due</div>
                        <div class="total-value"><?php echo format_currency($amount_due); ?></div>
                    </div>
                <?php else: ?>
                    <div class="zero-balance">
                        <div class="total-label">Your Balance</div>
                        <div class="total-value"><?php echo format_currency($amount_due); ?></div>
                        <p>No payment required. Your account is up to date.</p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
        <?php if (!$payment_status && $amount_due > 0): ?>
            <div class="payment-form">
                <h2>Make Payment</h2>
                
                <div class="amount-display">
                    Amount to Pay: <?php echo format_currency($amount_due); ?>
                </div>
                
                <form method="POST" action="">
                    <div class="transaction-form">
                        <div class="form-group">
                            <label for="transaction_id">Transaction ID:</label>
                            <input type="text" id="transaction_id" name="transaction_id" required 
                                   placeholder="Enter your payment transaction ID">
                            <small class="note">After making the payment through your bank or payment gateway, enter the transaction ID here.</small>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Submit Payment</button>
                    </div>
                </form>
                
                <p class="note" style="margin-top: 15px;">Note: Your meals for the current month will be activated after admin approval of this payment.</p>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <h2>Payment History</h2>
            
            <?php if (count($payment_history) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Amount</th>
                            <th>Transaction ID</th>
                            <th>Status</th>
                            <th>Submitted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payment_history as $payment): ?>
                            <tr>
                                <td><?php echo date('F Y', strtotime($payment['month_year'] . '-01')); ?></td>
                                <td><?php echo format_currency($payment['amount']); ?></td>
                                <td><?php echo $payment['transaction_id']; ?></td>
                                <td>
                                    <span class="status-<?php echo $payment['status']; ?>">
                                        <?php echo ucfirst($payment['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($payment['submitted_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No payment history found.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>
