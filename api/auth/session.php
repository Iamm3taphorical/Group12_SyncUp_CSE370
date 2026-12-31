<?php
// api/auth/session.php
session_start();
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

if (!isset($_SESSION['student_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "SELECT Student_ID, FName, LName, Email, Phone
         FROM STUDENT
         WHERE Student_ID = ?"
    );
    $stmt->execute([$_SESSION['student_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        session_destroy();
        echo json_encode(['success' => false, 'message' => 'Session expired']);
        exit;
    }

    $isSysAdmin = isSystemAdmin($user['Student_ID']);
    $_SESSION['is_system_admin'] = $isSysAdmin;

    echo json_encode([
        'success' => true,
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
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
