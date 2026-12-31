<?php
// api/enrollment/delete.php
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$actor_id = requireAuthenticatedStudent();
$is_sys_admin = isSystemAdmin($actor_id);
$student_id = trim($_POST['student_id'] ?? '');
if ($student_id === '') {
    $student_id = $actor_id;
}
$course_id = $_POST['course_id'] ?? '';

if (!$is_sys_admin && $student_id !== $actor_id) {
    echo json_encode(['success' => false, 'message' => 'You can only unenroll yourself']);
    exit;
}

if (!$student_id || !$course_id) {
    echo json_encode(['success' => false, 'message' => 'Student ID and Course ID are required']);
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM ENROLLMENT WHERE Student_ID = ? AND Course_ID = ?");
    $stmt->execute([$student_id, $course_id]);
    echo json_encode(['success' => true, 'message' => 'Enrollment removed']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
