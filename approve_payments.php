<?php
include '../includes/auth.php';
check_admin_auth();

include '../config/database.php';

// Handle payment approval/rejection
if (isset($_GET['action']) && isset($_GET['id'])) {
    $payment_id = $_GET['id'];
    $action = $_GET['action'];
    
    try {
        if ($action == 'approve') {
            $stmt = $pdo->prepare("UPDATE payments SET status = 'approved', approved_at = NOW() WHERE id = ?");
            $stmt->execute([$payment_id]);
            $_SESSION['success'] = "Payment approved successfully!";
        } elseif ($action == 'reject') {
            $stmt = $pdo->prepare("UPDATE payments SET status = 'rejected' WHERE id = ?");
            $stmt->execute([$payment_id]);
            $_SESSION['success'] = "Payment rejected!";
        }
        
        header("Location: approve_payments.php");
        exit();
    } catch(PDOException $e) {
        $error = "Failed to update payment: " . $e->getMessage();
    }
}

// Get pending payments
$stmt = $pdo->query("
    SELECT p.*, s.name as student_name, s.roll_number 
    FROM payments p 
    JOIN students s ON p.student_id = s.id 
    WHERE p.status = 'pending'
    ORDER BY p.submitted_at DESC
");
$pending_payments = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approve Payments - Meal Management System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <h1>Approve Payments</h1>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="card">
            <h2>Pending Payments</h2>
            
            <?php if (count($pending_payments) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Roll Number</th>
                            <th>Amount</th>
                            <th>Transaction ID</th>
                            <th>Month</th>
                            <th>Submitted At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_payments as $payment): ?>
                            <tr>
                                <td><?php echo $payment['student_name']; ?></td>
                                <td><?php echo $payment['roll_number']; ?></td>
                                <td>$<?php echo $payment['amount']; ?></td>
                                <td><?php echo $payment['transaction_id']; ?></td>
                                <td><?php echo date('F Y', strtotime($payment['month_year'] . '-01')); ?></td>
                                <td><?php echo date('M j, Y g:i A', strtotime($payment['submitted_at'])); ?></td>
                                <td>
                                    <a href="?action=approve&id=<?php echo $payment['id']; ?>" class="btn btn-success btn-sm">Approve</a>
                                    <a href="?action=reject&id=<?php echo $payment['id']; ?>" class="btn btn-error btn-sm">Reject</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No pending payments.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>
