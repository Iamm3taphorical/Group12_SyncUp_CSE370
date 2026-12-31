<?php
// api/enrollment/create.php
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
    echo json_encode(['success' => false, 'message' => 'You can only enroll yourself in courses']);
    exit;
}

if (!$student_id || !$course_id) {
    echo json_encode(['success' => false, 'message' => 'Student and Course are required']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO ENROLLMENT (Student_ID, Course_ID) VALUES (?, ?)");
    $stmt->execute([$student_id, $course_id]);
    echo json_encode(['success' => true, 'message' => 'Student enrolled in course']);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        echo json_encode(['success' => false, 'message' => 'Student is already enrolled in this course (or invalid ID)']);
    } else {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>
