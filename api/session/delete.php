<?php
// api/session/delete.php
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$actor_id = requireAuthenticatedStudent();
$session_id = $_POST['session_id'] ?? '';
if (!$session_id) {
    echo json_encode(['success' => false, 'message' => 'Session ID is required']);
    exit;
}

try {
    $sesStmt = $pdo->prepare("SELECT Group_ID FROM STUDY_SESSION WHERE Session_ID = ?");
    $sesStmt->execute([$session_id]);
    $existingGroupId = $sesStmt->fetchColumn();
    if (!$existingGroupId) {
        echo json_encode(['success' => false, 'message' => 'Study session not found']);
        exit;
    }
    if (!isGroupOrSystemAdmin($pdo, $actor_id, (int) $existingGroupId)) {
        echo json_encode(['success' => false, 'message' => 'Only a group admin or system admin can delete this session']);
        exit;
    }

    $stmt = $pdo->prepare("DELETE FROM STUDY_SESSION WHERE Session_ID = ?");
    $stmt->execute([$session_id]);
    echo json_encode(['success' => true, 'message' => 'Study session deleted']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
