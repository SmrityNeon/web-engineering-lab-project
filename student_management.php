<?php
include '../includes/auth.php';
check_admin_auth();

include '../config/database.php';

// Handle student status change
if (isset($_GET['action']) && isset($_GET['id'])) {
    $student_id = $_GET['id'];
    $action = $_GET['action'];
    
    try {
        if ($action == 'deactivate') {
            $stmt = $pdo->prepare("UPDATE students SET is_active = FALSE WHERE id = ?");
            $stmt->execute([$student_id]);
            $_SESSION['success'] = "Student deactivated successfully!";
        } elseif ($action == 'activate') {
            $stmt = $pdo->prepare("UPDATE students SET is_active = TRUE WHERE id = ?");
            $stmt->execute([$student_id]);
            $_SESSION['success'] = "Student activated successfully!";
        } elseif ($action == 'delete') {
            $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
            $stmt->execute([$student_id]);
            $_SESSION['success'] = "Student deleted successfully!";
        }
        
        header("Location: student_management.php");
        exit();
    } catch(PDOException $e) {
        $error = "Failed to update student: " . $e->getMessage();
    }
}

// Get all students
$stmt = $pdo->query("SELECT * FROM students ORDER BY name");
$students = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Management - Meal Management System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
            --primary-color: #2c5aa0;
            --secondary-color: #3ab54a;
            --accent-color: #f7931e;
            --warning-color: #ff6b35;
            --error-color: #e74c3c;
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
            max-width: 1400px;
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
            animation: slideIn 0.5s ease;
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
        
        /* Table Styling with Flexbox elements */
        .table-container {
            width: 100%;
            overflow-x: auto;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-top: 20px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 12px;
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
        
        .status-rejected {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* Button Styling */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            gap: 6px;
            margin: 2px;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 0.85rem;
        }
        
        .btn-primary { 
            background-color: var(--primary-color); 
            color: white;
            box-shadow: 0 3px 8px rgba(44, 90, 160, 0.3);
        }
        
        .btn-warning { 
            background-color: var(--warning-color); 
            color: white;
            box-shadow: 0 3px 8px rgba(255, 107, 53, 0.3);
        }
        
        .btn-success { 
            background-color: var(--secondary-color); 
            color: white;
            box-shadow: 0 3px 8px rgba(58, 181, 74, 0.3);
        }
        
        .btn-error { 
            background-color: var(--error-color); 
            color: white;
            box-shadow: 0 3px 8px rgba(231, 76, 60, 0.3);
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 12px rgba(0, 0, 0, 0.2);
        }
        
        .btn-primary:hover { background-color: #1e4785; }
        .btn-warning:hover { background-color: #e0562f; }
        .btn-success:hover { background-color: #2e913d; }
        .btn-error:hover { background-color: #c0392b; }
        
        /* Action Cell Styling */
        .action-cell {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
            justify-content: flex-start;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--gray-color);
            font-size: 1.2rem;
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
            
            .btn {
                padding: 8px 12px;
                font-size: 0.85rem;
            }
            
            .btn-sm {
                padding: 6px 10px;
                font-size: 0.8rem;
            }
            
            th, td {
                padding: 12px 10px;
                font-size: 0.95rem;
            }
            
            .action-cell {
                flex-direction: column;
                align-items: stretch;
            }
        }
        
        @media (max-width: 480px) {
            h1 {
                font-size: 1.8rem;
            }
            
            .card {
                padding: 20px;
            }
            
            th, td {
                padding: 10px 8px;
                font-size: 0.9rem;
            }
        }
        
        /* Animations */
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
        
        @keyframes slideIn {
            from {
                transform: translateX(-100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <h1>Student Management</h1>
        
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
            <h2><i>🎓</i> All Students</h2>
            
            <?php if (count($students) > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Roll Number</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($student['name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['roll_number']); ?></td>
                                    <td><?php echo htmlspecialchars($student['email']); ?></td>
                                    <td>
                                        <?php if ($student['is_active']): ?>
                                            <span class="status-badge status-approved">Active</span>
                                        <?php else: ?>
                                            <span class="status-badge status-rejected">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($student['created_at'])); ?></td>
                                    <td class="action-cell">
                                        <?php if ($student['is_active']): ?>
                                            <a href="?action=deactivate&id=<?php echo $student['id']; ?>" class="btn btn-warning btn-sm">Deactivate</a>
                                        <?php else: ?>
                                            <a href="?action=activate&id=<?php echo $student['id']; ?>" class="btn btn-success btn-sm">Activate</a>
                                        <?php endif; ?>
                                        <a href="?action=delete&id=<?php echo $student['id']; ?>" class="btn btn-error btn-sm" onclick="return confirm('Are you sure you want to delete this student? This action cannot be undone.')">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i style="font-size: 3rem; margin-bottom: 20px;">🎓</i>
                    <p>No students registered yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>
