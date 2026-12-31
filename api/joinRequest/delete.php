<?php
// api/joinRequest/delete.php
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$actor_id = requireAuthenticatedStudent();
$request_id = $_POST['request_id'] ?? '';
if (!$request_id) {
    echo json_encode(['success' => false, 'message' => 'Request ID required']);
    exit;
}

try {
    $reqStmt = $pdo->prepare("SELECT Student_ID, Group_ID FROM JOIN_REQUEST WHERE Request_ID = ?");
    $reqStmt->execute([$request_id]);
    $req = $reqStmt->fetch();
    if (!$req) {
        echo json_encode(['success' => false, 'message' => 'Join request not found']);
        exit;
    }

    if (!isSystemAdmin($actor_id) && $req['Student_ID'] !== $actor_id && !isGroupOrSystemAdmin($pdo, $actor_id, (int) $req['Group_ID'])) {
        echo json_encode(['success' => false, 'message' => 'Only the requester, a group admin, or system admin can delete this join request']);
        exit;
    }

    $stmt = $pdo->prepare("DELETE FROM JOIN_REQUEST WHERE Request_ID = ?");
    $stmt->execute([$request_id]);
    echo json_encode(['success' => true, 'message' => 'Join request deleted']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
