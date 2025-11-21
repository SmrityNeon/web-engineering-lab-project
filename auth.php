<?php

// Set the default timezone to Asia/Dhaka (GMT+6)
date_default_timezone_set('Asia/Dhaka');

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if student is authenticated
function check_student_auth() {
    if (!isset($_SESSION['student_id']) || !$_SESSION['student_logged_in']) {
        header("Location: ../student/login.php");
        exit();
    }
}

// Check if admin is authenticated
function check_admin_auth() {
    if (!isset($_SESSION['admin_id']) || !$_SESSION['admin_logged_in']) {
        header("Location: login.php");
        exit();
    }
}

// Check if user is already logged in (for login pages)
function check_if_already_logged_in() {
    if (isset($_SESSION['student_id']) && $_SESSION['student_logged_in']) {
        header("Location: ../student/dashboard.php");
        exit();
    }
    
    if (isset($_SESSION['admin_id']) && $_SESSION['admin_logged_in']) {
        header("Location: ../admin/dashboard.php");
        exit();
    }
}

// Redirect to login if not authenticated (for API calls)
function require_student_auth() {
    if (!isset($_SESSION['student_id']) || !$_SESSION['student_logged_in']) {
        http_response_code(401);
        echo json_encode(['error' => 'Authentication required']);
        exit();
    }
}

// Redirect to login if not authenticated (for API calls)
function require_admin_auth() {
    if (!isset($_SESSION['admin_id']) || !$_SESSION['admin_logged_in']) {
        http_response_code(401);
        echo json_encode(['error' => 'Authentication required']);
        exit();
    }
}
?>
