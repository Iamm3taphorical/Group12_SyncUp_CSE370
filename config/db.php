<?php
// config/db.php — Database connection for StudyGroupManagement (Compact 4-Module Project)
$host = '127.0.0.1';
$port = '3306';
$dbname = 'StudyGroupManagement';
$user = 'php_user';
$pass = 'password123';

try {
    $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database Connection Failed',
        'error' => $e->getMessage()
    ]);
    exit;
}
?>
