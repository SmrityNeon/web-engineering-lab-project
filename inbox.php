<?php
include '../includes/auth.php';
check_student_auth();
include '../config/database.php';
include '../includes/functions.php';
$student_id = $_SESSION['student_id'];
// Mark notification as read if requested
if (isset($_GET['mark_as_read']) && is_numeric($_GET['mark_as_read'])) {
    $notification_id = $_GET['mark_as_read'];
    
    try {
        $stmt = $pdo->prepare("
            UPDATE notifications SET is_read = TRUE 
            WHERE id = ? AND (student_id = ? OR student_id IS NULL)
        ");
        $stmt->execute([$notification_id, $student_id]);
        
        $_SESSION['success'] = "Notification marked as read";
        header("Location: inbox.php");
        exit();
    } catch(PDOException $e) {
        $error = "Failed to update notification: " . $e->getMessage();
    }
}
// Mark all as read
if (isset($_GET['mark_all_read'])) {
    try {
        $stmt = $pdo->prepare("
            UPDATE notifications SET is_read = TRUE 
            WHERE (student_id = ? OR student_id IS NULL) AND is_read = FALSE
        ");
        $stmt->execute([$student_id]);
        
        $_SESSION['success'] = "All notifications marked as read";
        header("Location: inbox.php");
        exit();
    } catch(PDOException $e) {
        $error = "Failed to update notifications: " . $e->getMessage();
    }
}
// Get notifications
$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE student_id = ? OR student_id IS NULL 
    ORDER BY created_at DESC
");
$stmt->execute([$student_id]);
$notifications = $stmt->fetchAll();
// Count unread notifications
$unread_count = get_unread_notification_count($student_id, $pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inbox - Meal Management System</title>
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
            display: flex;
            flex-direction: column;
            color: #333;
        }

        main {
            flex: 1;
            padding: 20px 0;
        }

        .inbox-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.2);
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: float 6s ease-in-out infinite;
        }

        .header-content {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .inbox-icon {
            width: 70px;
            height: 70px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
        }

        .header-info h1 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .unread-counter {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 16px;
            opacity: 0.9;
        }

        .unread-badge {
            background: rgba(255, 255, 255, 0.3);
            padding: 4px 12px;
            border-radius: 15px;
            font-weight: 600;
        }

        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            font-size: 15px;
            font-weight: 500;
            animation: slideIn 0.4s ease-out;
        }

        .alert-success {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
            border: 1px solid #10b981;
            border-left: 4px solid #10b981;
        }

        .alert-error {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: #dc2626;
            border: 1px solid #f87171;
            border-left: 4px solid #dc2626;
        }

        .alert i {
            margin-right: 12px;
            font-size: 18px;
        }

        .inbox-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .inbox-toolbar {
            padding: 25px 30px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
        }

        .toolbar-left h2 {
            color: #2d3748;
            font-size: 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .notification-stats {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 14px;
            color: #64748b;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            border: none;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 13px;
        }

        .notifications-container {
            padding: 30px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 30px;
            color: #64748b;
        }

        .empty-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 40px;
            color: #94a3b8;
        }

        .notification-item {
            background: white;
            border: 2px solid #f1f5f9;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .notification-item:hover {
            border-color: #e2e8f0;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }

        .notification-item.unread {
            background: linear-gradient(135deg, #eff6ff, #dbeafe);
            border-color: #3b82f6;
            border-left: 6px solid #3b82f6;
        }

        .notification-item.unread::before {
            content: '';
            position: absolute;
            top: 20px;
            right: 20px;
            width: 12px;
            height: 12px;
            background: #ef4444;
            border-radius: 50%;
            box-shadow: 0 0 10px rgba(239, 68, 68, 0.5);
        }

        .notification-item.read {
            background: #fafbfc;
            opacity: 0.8;
        }

        .notification-header {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 15px;
        }

        .notification-icon {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
            flex-shrink: 0;
        }

        .notification-content {
            flex: 1;
            min-width: 0;
        }

        .notification-title {
            color: #1e293b;
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
            line-height: 1.4;
        }

        .notification-message {
            color: #64748b;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .notification-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
            padding-top: 15px;
            border-top: 1px solid #f1f5f9;
        }

        .notification-meta {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 14px;
            color: #64748b;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .notification-actions {
            display: flex;
            gap: 10px;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-10px) rotate(2deg); }
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-15px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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

        .inbox-container > * {
            animation: fadeInUp 0.6s ease-out forwards;
        }

        .inbox-container > *:nth-child(1) { animation-delay: 0.1s; }
        .inbox-container > *:nth-child(2) { animation-delay: 0.2s; }
        .inbox-container > *:nth-child(3) { animation-delay: 0.3s; }

        @media (max-width: 768px) {
            .inbox-container {
                padding: 0 15px;
            }

            .page-header {
                padding: 30px 20px;
                margin-bottom: 20px;
            }

            .header-content {
                flex-direction: column;
                align-items: flex-start;
                text-align: left;
            }

            .header-left {
                width: 100%;
            }

            .inbox-icon {
                width: 60px;
                height: 60px;
                font-size: 28px;
            }

            .header-info h1 {
                font-size: 26px;
            }

            .inbox-toolbar {
                padding: 20px;
                flex-direction: column;
                align-items: flex-start;
            }

            .toolbar-left {
                width: 100%;
                margin-bottom: 15px;
            }

            .notifications-container {
                padding: 20px;
            }

            .notification-item {
                padding: 20px;
            }

            .notification-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .notification-footer {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .notification-actions {
                width: 100%;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }

            .notification-stats {
                flex-wrap: wrap;
            }
        }

        @media (max-width: 480px) {
            .page-header {
                padding: 25px 15px;
            }

            .header-info h1 {
                font-size: 22px;
            }

            .notifications-container {
                padding: 15px;
            }

            .notification-item {
                padding: 15px;
            }
        }

        /* Footer fixes */
        footer {
            margin-top: auto;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main>
        <div class="inbox-container">
            <div class="page-header">
                <div class="header-content">
                    <div class="header-left">
                        <div class="inbox-icon">
                            <i class="fas fa-inbox"></i>
                        </div>
                        <div class="header-info">
                            <h1>Your Inbox</h1>
                            <div class="unread-counter">
                                <i class="fas fa-envelope"></i>
                                <span class="unread-badge"><?php echo $unread_count; ?> unread</span>
                                <span>•</span>
                                <span><?php echo count($notifications); ?> total messages</span>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($unread_count > 0): ?>
                        <a href="?mark_all_read=1" class="btn btn-primary">
                            <i class="fas fa-check-double"></i>
                            Mark All as Read
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <div class="inbox-card">
                <div class="inbox-toolbar">
                    <div class="toolbar-left">
                        <h2>
                            <i class="fas fa-list"></i>
                            All Notifications
                        </h2>
                        <div class="notification-stats">
                            <div class="stat-item">
                                <i class="fas fa-circle" style="color: #3b82f6;"></i>
                                <span><?php echo $unread_count; ?> Unread</span>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-circle" style="color: #94a3b8;"></i>
                                <span><?php echo count($notifications) - $unread_count; ?> Read</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="notifications-container">
                    <?php if (count($notifications) > 0): ?>
                        <?php foreach ($notifications as $notification): ?>
                            <div class="notification-item <?php echo $notification['is_read'] ? 'read' : 'unread'; ?>">
                                <div class="notification-header">
                                    <div class="notification-icon">
                                        <?php if ($notification['is_read']): ?>
                                            <i class="fas fa-envelope-open"></i>
                                        <?php else: ?>
                                            <i class="fas fa-envelope"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="notification-content">
                                        <h3 class="notification-title">
                                            <?php echo htmlspecialchars($notification['title']); ?>
                                        </h3>
                                        <div class="notification-message">
                                            <?php echo nl2br(htmlspecialchars($notification['message'])); ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="notification-footer">
                                    <div class="notification-meta">
                                        <div class="meta-item">
                                            <i class="fas fa-clock"></i>
                                            <span><?php echo date('M j, Y g:i A', strtotime($notification['created_at'])); ?></span>
                                        </div>
                                        <div class="meta-item">
                                            <i class="fas fa-tag"></i>
                                            <span><?php echo $notification['is_read'] ? 'Read' : 'Unread'; ?></span>
                                        </div>
                                    </div>
                                    
                                    <?php if (!$notification['is_read']): ?>
                                        <div class="notification-actions">
                                            <a href="?mark_as_read=<?php echo $notification['id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-check"></i>
                                                Mark as Read
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-icon">
                                <i class="fas fa-inbox"></i>
                            </div>
                            <h3 style="color: #475569; margin-bottom: 10px;">No notifications yet</h3>
                            <p>When you receive notifications, they'll appear here.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
    
    <?php include '../includes/footer.php'; ?>

    <script>
        // Add subtle animations and interactions
        document.addEventListener('DOMContentLoaded', function() {
            // Add click animation to notification items
            const notifications = document.querySelectorAll('.notification-item');
            notifications.forEach(notification => {
                notification.addEventListener('click', function(e) {
                    if (!e.target.closest('.btn')) {
                        this.style.transform = 'scale(0.98)';
                        setTimeout(() => {
                            this.style.transform = 'translateY(-2px)';
                        }, 150);
                    }
                });
            });

            // Auto-hide success messages after 5 seconds
            const successAlert = document.querySelector('.alert-success');
            if (successAlert) {
                setTimeout(() => {
                    successAlert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    successAlert.style.opacity = '0';
                    successAlert.style.transform = 'translateY(-10px)';
                    setTimeout(() => {
                        successAlert.remove();
                    }, 500);
                }, 5000);
            }
        });
    </script>
</body>
</html>
