<?php
// api/student/create.php
require_once '../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$student_id = trim($_POST['student_id'] ?? '');
$fname = trim($_POST['fname'] ?? '');
$lname = trim($_POST['lname'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';

if (!$student_id || !$fname || !$lname || !$email || !$password) {
    echo json_encode(['success' => false, 'message' => 'Student ID, First Name, Last Name, Email, and Password are required']);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "INSERT INTO STUDENT (Student_ID, FName, LName, Email, Password, Phone)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$student_id, $fname, $lname, $email, password_hash($password, PASSWORD_DEFAULT), $phone ?: null]);

    echo json_encode(['success' => true, 'message' => 'Student profile created']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
