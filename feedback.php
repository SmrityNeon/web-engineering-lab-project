<?php
include '../includes/auth.php';
check_student_auth();

include '../config/database.php';
include '../includes/functions.php';

$student_id = $_SESSION['student_id'];

// Handle feedback submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $type = $_POST['type'];
    $message = sanitize_input($_POST['message']);
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO feedback (student_id, type, message) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$student_id, $type, $message]);
        
        $_SESSION['success'] = "Feedback submitted successfully!";
        header("Location: feedback.php");
        exit();
    } catch(PDOException $e) {
        $error = "Failed to submit feedback: " . $e->getMessage();
    }
}

// Get feedback history
$stmt = $pdo->prepare("
    SELECT * FROM feedback 
    WHERE student_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$student_id]);
$feedback_history = $stmt->fetchAll();

// Dashboard statistics
$stmt_stats = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN type = 'complaint' THEN 1 ELSE 0 END) as complaints,
        SUM(CASE WHEN type = 'suggestion' THEN 1 ELSE 0 END) as suggestions,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved
    FROM feedback 
    WHERE student_id = ?
");
$stmt_stats->execute([$student_id]);
$stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback - Meal Management System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* ... [your existing styles remain unchanged] ... */

        /* NEW: Dashboard Stats Cards */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow: hidden;
            border-left: 4px solid #667eea;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, #667eea, #764ba2);
        }

        .stat-card h3 {
            color: #64748b;
            font-size: 1rem;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .stat-card p {
            font-size: 2rem;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
        }

        .stat-card.complaints::before { background-color: #ef4444; }
        .stat-card.suggestions::before { background-color: #3b82f6; }
        .stat-card.pending::before { background-color: #f59e0b; }
        .stat-card.in_progress::before { background-color: #60a5fa; }
        .stat-card.resolved::before { background-color: #10b981; }
        .stat-card.total::before { background-color: #667eea; }

        .stat-card.complaints h3 { color: #dc2626; }
        .stat-card.suggestions h3 { color: #2563eb; }
        .stat-card.pending h3 { color: #d97706; }
        .stat-card.in_progress h3 { color: #2563eb; }
        .stat-card.resolved h3 { color: #059669; }
        .stat-card.total h3 { color: #667eea; }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-comments"></i> Feedback & Complaints</h1>
            <p>Share your thoughts and help us improve our meal management system</p>
        </div>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- NEW: Feedback Dashboard -->
        <div class="card">
            <h2><i class="fas fa-chart-line"></i> Feedback Dashboard</h2>
            <div class="dashboard-grid">
                <div class="stat-card total">
                    <h3>Total Feedback</h3>
                    <p><?php echo $stats['total'] ?? 0; ?></p>
                </div>
                <div class="stat-card complaints">
                    <h3>Complaints</h3>
                    <p><?php echo $stats['complaints'] ?? 0; ?></p>
                </div>
                <div class="stat-card suggestions">
                    <h3>Suggestions</h3>
                    <p><?php echo $stats['suggestions'] ?? 0; ?></p>
                </div>
                <div class="stat-card pending">
                    <h3>Pending</h3>
                    <p><?php echo $stats['pending'] ?? 0; ?></p>
                </div>
                <div class="stat-card in_progress">
                    <h3>In Progress</h3>
                    <p><?php echo $stats['in_progress'] ?? 0; ?></p>
                </div>
                <div class="stat-card resolved">
                    <h3>Resolved</h3>
                    <p><?php echo $stats['resolved'] ?? 0; ?></p>
                </div>
            </div>
        </div>

        <div class="content-layout">
            <div class="card">
                <h2><i class="fas fa-pen"></i> Submit New Feedback</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="type"><i class="fas fa-tag"></i> Feedback Type</label>
                        <select id="type" name="type" required>
                            <option value="complaint">🚨 Complaint</option>
                            <option value="suggestion">💡 Suggestion</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="message"><i class="fas fa-message"></i> Your Message</label>
                        <textarea id="message" name="message" rows="5" required 
                                  placeholder="Please describe your complaint or suggestion in detail. The more information you provide, the better we can assist you."></textarea>
                    </div>
                    
                    <button type="submit" class="btn">
                        <i class="fas fa-paper-plane"></i>
                        Submit Feedback
                    </button>
                </form>
            </div>
            
            <div class="card">
                <h2><i class="fas fa-history"></i> Your Feedback History</h2>
                
                <?php if (count($feedback_history) > 0): ?>
                    <div class="history-grid">
                        <?php foreach ($feedback_history as $feedback): ?>
                            <div class="feedback-item">
                                <div class="feedback-header">
                                    <span class="feedback-type <?php echo $feedback['type']; ?>">
                                        <span class="icon-<?php echo $feedback['type']; ?>"></span>
                                        <?php echo ucfirst($feedback['type']); ?>
                                    </span>
                                    <span class="feedback-date">
                                        <i class="fas fa-calendar"></i>
                                        <?php echo date('M j, Y', strtotime($feedback['created_at'])); ?>
                                    </span>
                                </div>
                                
                                <div class="feedback-message">
                                    <?php echo htmlspecialchars($feedback['message']); ?>
                                </div>
                                
                                <span class="status-badge status-<?php echo $feedback['status']; ?>">
                                    <i class="fas fa-circle"></i>
                                    <?php echo ucfirst(str_replace('_', ' ', $feedback['status'])); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>No feedback yet</h3>
                        <p>You haven't submitted any feedback. Use the form above to share your thoughts!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>
