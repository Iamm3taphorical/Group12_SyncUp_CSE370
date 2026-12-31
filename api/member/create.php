<?php
// api/member/create.php
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$actor_id = requireAuthenticatedStudent();
$student_id = trim($_POST['student_id'] ?? $actor_id);
$group_id = $_POST['group_id'] ?? '';
$role = $_POST['role'] ?? 'Member';
$status = $_POST['status'] ?? 'Active';

if (!$student_id || !$group_id) {
    echo json_encode(['success' => false, 'message' => 'Student and Study Group are required']);
    exit;
}
if (!in_array($role, ['Admin', 'Member'], true)) $role = 'Member';
if (!in_array($status, ['Active', 'Inactive'], true)) $status = 'Active';

try {
    $grpStmt = $pdo->prepare("SELECT Visibility FROM STUDY_GROUP WHERE Group_ID = ?");
    $grpStmt->execute([$group_id]);
    $visibility = $grpStmt->fetchColumn();
    if (!$visibility) {
        echo json_encode(['success' => false, 'message' => 'Study group not found']);
        exit;
    }

    $isSelfPublicJoin = ($student_id === $actor_id && $visibility === 'Public' && $role === 'Member' && $status === 'Active');
    if (!$isSelfPublicJoin && !isGroupOrSystemAdmin($pdo, $actor_id, (int) $group_id)) {
        echo json_encode(['success' => false, 'message' => 'Only a group admin can add members directly']);
        exit;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO GROUP_MEMBER (Student_ID, Group_ID, Role, Status)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE Role = VALUES(Role), Status = VALUES(Status), Joined_At = CURRENT_TIMESTAMP"
    );
    $stmt->execute([$student_id, $group_id, $role, $status]);
    echo json_encode(['success' => true, 'message' => $isSelfPublicJoin ? 'Joined study group' : 'Member added to group']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
