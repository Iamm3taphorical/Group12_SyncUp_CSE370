<?php
// api/student/update.php
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$actor_id = requireAuthenticatedStudent();
$is_sys_admin = isSystemAdmin($actor_id);
$student_id = trim($_POST['student_id'] ?? $actor_id);
if ($student_id === '') {
    $student_id = $actor_id;
}
$fname = trim($_POST['fname'] ?? '');
$lname = trim($_POST['lname'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');

if (!$is_sys_admin && $student_id !== $actor_id) {
    echo json_encode(['success' => false, 'message' => 'You can only edit your own profile']);
    exit;
}

if (!$student_id || !$fname || !$lname || !$email) {
    echo json_encode(['success' => false, 'message' => 'Student ID, First Name, Last Name, and Email are required']);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "UPDATE STUDENT SET FName = ?, LName = ?, Email = ?, Phone = ? WHERE Student_ID = ?"
    );
    $stmt->execute([$fname, $lname, $email, $phone ?: null, $student_id]);

    if ($student_id === $actor_id) {
        $_SESSION['fname'] = $fname;
        $_SESSION['lname'] = $lname;
        $_SESSION['email'] = $email;
        $_SESSION['phone'] = $phone ?: null;
    }

    $msg = ($student_id === $actor_id)
        ? 'Your profile has been updated'
        : 'Student profile updated';
    echo json_encode(['success' => true, 'message' => $msg]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
