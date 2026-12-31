<?php
// api/course/update.php
require_once '../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$course_id = $_POST['course_id'] ?? '';
$code = strtoupper(trim($_POST['course_code'] ?? ''));
$name = trim($_POST['course_name'] ?? '');
$credits = $_POST['credits'] ?? '';

if (!$course_id || !$code || !$name || !is_numeric($credits) || (float)$credits <= 0) {
    echo json_encode(['success' => false, 'message' => 'Course ID, Code, Name, and valid Credits are required']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE COURSE SET Course_Code = ?, Course_Name = ?, Credits = ? WHERE Course_ID = ?");
    $stmt->execute([$code, $name, (float)$credits, $course_id]);
    echo json_encode(['success' => true, 'message' => 'Course updated']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
