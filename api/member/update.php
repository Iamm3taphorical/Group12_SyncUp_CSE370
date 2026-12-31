<?php
// api/member/update.php
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$actor_id = requireAuthenticatedStudent();
$student_id = trim($_POST['student_id'] ?? '');
$group_id = $_POST['group_id'] ?? '';
$role = $_POST['role'] ?? '';
$status = $_POST['status'] ?? '';

if (!$student_id || !$group_id) {
    echo json_encode(['success' => false, 'message' => 'Student ID and Group ID are required']);
    exit;
}

if (!isGroupOrSystemAdmin($pdo, $actor_id, (int) $group_id)) {
    echo json_encode(['success' => false, 'message' => 'Only a group admin can update member roles or status']);
    exit;
}

$fields = [];
$params = [];
if ($role && in_array($role, ['Admin', 'Member'], true)) {
    $fields[] = 'Role = ?';
    $params[] = $role;
}
if ($status && in_array($status, ['Active', 'Inactive'], true)) {
    $fields[] = 'Status = ?';
    $params[] = $status;
}

if (empty($fields)) {
    echo json_encode(['success' => false, 'message' => 'Nothing valid to update']);
    exit;
}

$params[] = $student_id;
$params[] = $group_id;

try {
    $sql = "UPDATE GROUP_MEMBER SET " . implode(', ', $fields) . " WHERE Student_ID = ? AND Group_ID = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode(['success' => true, 'message' => 'Membership updated']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
