<?php
// api/member/delete.php — Handles both "Leave Group" (self) and "Remove Member" (admin)
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$current_user = requireAuthenticatedStudent();
$student_id = trim($_POST['student_id'] ?? '');
$group_id = $_POST['group_id'] ?? '';

if (!$student_id || !$group_id) {
    echo json_encode(['success' => false, 'message' => 'Student ID and Group ID are required']);
    exit;
}

try {
    if ($current_user !== $student_id && !isGroupOrSystemAdmin($pdo, $current_user, (int) $group_id)) {
        echo json_encode(['success' => false, 'message' => 'Only a group admin can remove other members']);
        exit;
    }

    $stmt = $pdo->prepare("DELETE FROM GROUP_MEMBER WHERE Student_ID = ? AND Group_ID = ?");
    $stmt->execute([$student_id, $group_id]);

    $msg = ($current_user === $student_id)
        ? 'You have left the study group'
        : 'Member removed from study group';
    echo json_encode(['success' => true, 'message' => $msg]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
