<?php
// api/auth/register.php
session_start();
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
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

if (isSystemAdmin($student_id)) {
    echo json_encode(['success' => false, 'message' => 'That Student ID is reserved for System Admin']);
    exit;
}

try {
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        "INSERT INTO STUDENT (Student_ID, FName, LName, Email, Password, Phone)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$student_id, $fname, $lname, $email, $hashed, $phone ?: null]);

    $_SESSION['student_id'] = $student_id;
    $_SESSION['fname'] = $fname;
    $_SESSION['lname'] = $lname;
    $_SESSION['email'] = $email;
    $_SESSION['phone'] = $phone ?: null;
    $_SESSION['is_system_admin'] = false;

    echo json_encode([
        'success' => true,
        'message' => 'Account registered successfully',
        'user' => [
            'Student_ID' => $student_id,
            'FName' => $fname,
            'LName' => $lname,
            'Full_Name' => trim($fname . ' ' . $lname),
            'Email' => $email,
            'Phone' => $phone ?: null,
            'Is_System_Admin' => false
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()]);
}
?>
