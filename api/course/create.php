<?php
// api/course/create.php
require_once '../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$code = strtoupper(trim($_POST['course_code'] ?? ''));
$name = trim($_POST['course_name'] ?? '');
$credits = $_POST['credits'] ?? '3.0';

if (!$code || !$name || !is_numeric($credits) || (float)$credits <= 0) {
    echo json_encode(['success' => false, 'message' => 'Course Code, Course Name, and valid Credits (> 0) are required']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO COURSE (Course_Code, Course_Name, Credits) VALUES (?, ?, ?)");
    $stmt->execute([$code, $name, (float)$credits]);
    echo json_encode(['success' => true, 'message' => 'Course added successfully']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
