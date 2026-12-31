<?php
// api/course/delete.php
require_once '../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$course_id = $_POST['course_id'] ?? '';
if (!$course_id) {
    echo json_encode(['success' => false, 'message' => 'Course ID is required']);
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM COURSE WHERE Course_ID = ?");
    $stmt->execute([$course_id]);
    echo json_encode(['success' => true, 'message' => 'Course deleted']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
