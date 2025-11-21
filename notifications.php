<?php
include '../includes/auth.php';
check_admin_auth();

include '../config/database.php';

// Handle sending notifications
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $message = $_POST['message'];
    $send_to = $_POST['send_to'];
    $student_id = ($send_to == 'specific' && !empty($_POST['student_id'])) ? $_POST['student_id'] : null;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (student_id, title, message) VALUES (?, ?, ?)");
        $stmt->execute([$student_id, $title, $message]);
        
        $_SESSION['success'] = "Notification sent successfully!";
        header("Location: notifications.php");
        exit();
    } catch(PDOException $e) {
        $error = "Failed to send notification: " . $e->getMessage();
    }
}

// Get all students for dropdown
$stmt = $pdo->query("SELECT id, name, roll_number FROM students ORDER BY name");
$students = $stmt->fetchAll();

// Get sent notifications
$stmt = $pdo->query("
    SELECT n.*, s.name as student_name 
    FROM notifications n 
    LEFT JOIN students s ON n.student_id = s.id 
    ORDER BY n.created_at DESC
");
$notifications = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Notifications - Meal Management System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #7209b7;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --success: #2ecc71;
            --danger: #e74c3c;
            --warning: #f39c12;
            --info: #3498db;
            --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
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
            color: var(--dark);
            line-height: 1.6;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .page-title {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
            color: var(--dark);
        }
        
        .page-title i {
            background: var(--primary);
            color: white;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            margin-right: 15px;
            font-size: 24px;
        }
        
        .page-title h1 {
            font-weight: 700;
            font-size: 28px;
        }
        
        .page-title p {
            color: var(--gray);
            font-size: 16px;
            margin-top: 5px;
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }
        
        @media (max-width: 992px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .card {
            background: white;
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
            transition: var(--transition);
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        
        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            display: flex;
            align-items: center;
        }
        
        .card-header h2 {
            font-size: 20px;
            font-weight: 600;
            color: var(--dark);
        }
        
        .card-header i {
            margin-right: 10px;
            color: var(--primary);
        }
        
        .card-body {
            padding: 25px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }
        
        .form-control {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid #e1e5eb;
            border-radius: 10px;
            font-size: 15px;
            transition: var(--transition);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.15);
        }
        
        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }
        
        .radio-group {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .radio-option {
            display: flex;
            align-items: center;
            cursor: pointer;
        }
        
        .radio-option input {
            margin-right: 8px;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 14px 28px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .btn i {
            margin-right: 8px;
        }
        
        .alert {
            padding: 16px 20px;
            border-radius: 10px;
            margin-bottom: 24px;
            font-weight: 500;
            display: flex;
            align-items: center;
            animation: fadeIn 0.5s ease;
        }
        
        .alert i {
            margin-right: 10px;
            font-size: 20px;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .alert-success {
            background-color: #e7f9ed;
            color: #27ae60;
            border: 1px solid #abebc6;
        }
        
        .alert-error {
            background-color: #fdecea;
            color: #e74c3c;
            border: 1px solid #f5b7b1;
        }
        
        .notification-list {
            max-height: 600px;
            overflow-y: auto;
        }
        
        .notification-item {
            display: flex;
            padding: 20px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            transition: var(--transition);
        }
        
        .notification-item:hover {
            background: #f9fafc;
        }
        
        .notification-icon {
            width: 50px;
            height: 50px;
            background: #eef2ff;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            color: var(--primary);
            font-size: 20px;
        }
        
        .notification-content {
            flex: 1;
        }
        
        .notification-title {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
            font-size: 16px;
        }
        
        .notification-message {
            color: var(--gray);
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .notification-meta {
            display: flex;
            align-items: center;
            font-size: 13px;
            color: var(--gray);
        }
        
        .notification-date {
            margin-right: 15px;
        }
        
        .notification-recipient {
            background: #e8f4ff;
            color: var(--info);
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .no-notifications {
            text-align: center;
            padding: 40px 20px;
            color: var(--gray);
        }
        
        .no-notifications i {
            font-size: 50px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        .no-notifications p {
            font-size: 16px;
        }
        
        .hidden {
            display: none;
        }
        
        /* Custom select styling */
        .select-wrapper {
            position: relative;
        }
        
        .select-wrapper:after {
            content: "▼";
            font-size: 12px;
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            pointer-events: none;
            color: var(--gray);
        }
        
        /* Scrollbar styling */
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #c5c5c5;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #a5a5a5;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-title">
            <i class="fas fa-bell"></i>
            <div>
                <h1>Notification Center</h1>
                <p>Send alerts and view notification history</p>
            </div>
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
        
        <div class="dashboard-grid">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-paper-plane"></i>
                    <h2>Send New Notification</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="form-group">
                            <label class="form-label" for="title">Notification Title</label>
                            <input type="text" id="title" name="title" class="form-control" placeholder="Enter notification title" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="message">Message Content</label>
                            <textarea id="message" name="message" class="form-control" rows="4" placeholder="Type your message here..." required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Recipient Selection</label>
                            <div class="radio-group">
                                <label class="radio-option">
                                    <input type="radio" name="send_to" value="all" checked onchange="toggleStudentSelect()">
                                    All Students
                                </label>
                                <label class="radio-option">
                                    <input type="radio" name="send_to" value="specific" onchange="toggleStudentSelect()">
                                    Specific Student
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-group hidden" id="student-select">
                            <label class="form-label" for="student_id">Select Student</label>
                            <div class="select-wrapper">
                                <select id="student_id" name="student_id" class="form-control">
                                    <?php foreach ($students as $student): ?>
                                        <option value="<?php echo $student['id']; ?>">
                                            <?php echo htmlspecialchars($student['name']) . ' (' . htmlspecialchars($student['roll_number']) . ')'; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn">
                            <i class="fas fa-paper-plane"></i>
                            Send Notification
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-history"></i>
                    <h2>Notification History</h2>
                </div>
                <div class="card-body">
                    <div class="notification-list">
                        <?php if (count($notifications) > 0): ?>
                            <?php foreach ($notifications as $notification): ?>
                                <div class="notification-item">
                                    <div class="notification-icon">
                                        <i class="fas fa-bell"></i>
                                    </div>
                                    <div class="notification-content">
                                        <div class="notification-title"><?php echo htmlspecialchars($notification['title']); ?></div>
                                        <div class="notification-message"><?php echo nl2br(htmlspecialchars($notification['message'])); ?></div>
                                        <div class="notification-meta">
                                            <span class="notification-date">
                                                <i class="far fa-clock"></i>
                                                <?php echo date('M j, Y g:i A', strtotime($notification['created_at'])); ?>
                                            </span>
                                            <span class="notification-recipient">
                                                <?php if ($notification['student_id']): ?>
                                                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($notification['student_name']); ?>
                                                <?php else: ?>
                                                    <i class="fas fa-users"></i> All Students
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-notifications">
                                <i class="fas fa-bell-slash"></i>
                                <p>No notifications sent yet</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function toggleStudentSelect() {
            const sendToSpecific = document.querySelector('input[name="send_to"][value="specific"]').checked;
            const studentSelect = document.getElementById('student-select');
            
            if (sendToSpecific) {
                studentSelect.classList.remove('hidden');
            } else {
                studentSelect.classList.add('hidden');
            }
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', toggleStudentSelect);
    </script>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>
