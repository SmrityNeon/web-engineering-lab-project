<?php
date_default_timezone_set('Asia/Dhaka'); // GMT+6 for Bangladesh
// Or use: 'Etc/GMT-6' — but "Asia/Dhaka" is preferred for DST & regional accuracy

$host = 'localhost';
$dbname = 'meal_management';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // ✅ Set MySQL session timezone to GMT+6 via PDO
    $pdo->exec("SET time_zone = '+06:00'");

} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>
