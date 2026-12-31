<?php
// api/auth/update_profile.php
session_start();
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

if (!isset($_SESSION['student_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$student_id = $_SESSION['student_id'];
$fname = trim($_POST['fname'] ?? '');
$lname = trim($_POST['lname'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$new_password = $_POST['new_password'] ?? '';

if (!$fname || !$lname || !$email) {
    echo json_encode(['success' => false, 'message' => 'First Name, Last Name, and Email are required']);
    exit;
}

try {
    if ($new_password !== '') {
        $stmt = $pdo->prepare(
            "UPDATE STUDENT SET FName = ?, LName = ?, Email = ?, Phone = ?, Password = ? WHERE Student_ID = ?"
        );
        $stmt->execute([$fname, $lname, $email, $phone ?: null, password_hash($new_password, PASSWORD_DEFAULT), $student_id]);
    } else {
        $stmt = $pdo->prepare(
            "UPDATE STUDENT SET FName = ?, LName = ?, Email = ?, Phone = ? WHERE Student_ID = ?"
        );
        $stmt->execute([$fname, $lname, $email, $phone ?: null, $student_id]);
    }

    $isSysAdmin = isSystemAdmin($student_id);
    $_SESSION['fname'] = $fname;
    $_SESSION['lname'] = $lname;
    $_SESSION['email'] = $email;
    $_SESSION['phone'] = $phone ?: null;
    $_SESSION['is_system_admin'] = $isSysAdmin;

    echo json_encode([
        'success' => true,
        'message' => 'Profile updated successfully',
        'user' => [
            'Student_ID' => $student_id,
            'FName' => $fname,
            'LName' => $lname,
            'Full_Name' => trim($fname . ' ' . $lname),
            'Email' => $email,
            'Phone' => $phone ?: null,
            'Is_System_Admin' => $isSysAdmin
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
