<?php
// api/student/delete.php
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
if (!$student_id) {
    echo json_encode(['success' => false, 'message' => 'Student ID is required']);
    exit;
}

if (isSystemAdmin($student_id)) {
    echo json_encode(['success' => false, 'message' => 'System Admin account cannot be deleted']);
    exit;
}

if (!$is_sys_admin && $student_id !== $actor_id) {
    echo json_encode(['success' => false, 'message' => 'You cannot delete another student account']);
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM STUDENT WHERE Student_ID = ?");
    $stmt->execute([$student_id]);
    if ($stmt->rowCount() > 0) {
        if ($student_id === $actor_id) {
            session_destroy();
            echo json_encode(['success' => true, 'message' => 'Account deleted']);
        } else {
            echo json_encode(['success' => true, 'message' => 'Student account deleted']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Student not found']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
