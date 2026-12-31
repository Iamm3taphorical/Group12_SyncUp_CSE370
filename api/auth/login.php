<?php
// api/auth/login.php
session_start();
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$identifier = trim($_POST['student_id'] ?? '');
$password = $_POST['password'] ?? '';

if (!$identifier || !$password) {
    echo json_encode(['success' => false, 'message' => 'Student ID / Email and Password are required']);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "SELECT Student_ID, FName, LName, Email, Password, Phone
         FROM STUDENT
         WHERE Student_ID = ? OR Email = ?"
    );
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'No account found with that Student ID or Email']);
        exit;
    }

    if ($password === $user['Password'] || password_verify($password, $user['Password'])) {
        $isSysAdmin = isSystemAdmin($user['Student_ID']);
        $_SESSION['student_id'] = $user['Student_ID'];
        $_SESSION['fname'] = $user['FName'];
        $_SESSION['lname'] = $user['LName'];
        $_SESSION['email'] = $user['Email'];
        $_SESSION['phone'] = $user['Phone'];
        $_SESSION['is_system_admin'] = $isSysAdmin;

        echo json_encode([
            'success' => true,
            'message' => 'Login successful',
            'user' => [
                'Student_ID' => $user['Student_ID'],
                'FName' => $user['FName'],
                'LName' => $user['LName'],
                'Full_Name' => trim($user['FName'] . ' ' . $user['LName']),
                'Email' => $user['Email'],
                'Phone' => $user['Phone'],
                'Is_System_Admin' => $isSysAdmin
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Incorrect password']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
