<?php
// api/joinRequest/update.php
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$actor_id = requireAuthenticatedStudent();
$request_id = $_POST['request_id'] ?? '';
$status = $_POST['status'] ?? '';

if (!$request_id || !in_array($status, ['Accepted', 'Rejected', 'Pending'], true)) {
    echo json_encode(['success' => false, 'message' => 'Valid Request ID and Status (Accepted/Rejected) required']);
    exit;
}

try {
    $pdo->beginTransaction();

    $reqStmt = $pdo->prepare("SELECT Student_ID, Group_ID FROM JOIN_REQUEST WHERE Request_ID = ?");
    $reqStmt->execute([$request_id]);
    $req = $reqStmt->fetch();
    if (!$req) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Join request not found']);
        exit;
    }

    if (!isGroupOrSystemAdmin($pdo, $actor_id, (int) $req['Group_ID'])) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Only a group admin or system admin can review this join request']);
        exit;
    }

    $upd = $pdo->prepare("UPDATE JOIN_REQUEST SET Status = ? WHERE Request_ID = ?");
    $upd->execute([$status, $request_id]);

    if ($status === 'Accepted') {
        $ins = $pdo->prepare(
            "INSERT INTO GROUP_MEMBER (Student_ID, Group_ID, Role, Status)
             VALUES (?, ?, 'Member', 'Active')
             ON DUPLICATE KEY UPDATE Status = 'Active', Joined_At = CURRENT_TIMESTAMP"
        );
        $ins->execute([$req['Student_ID'], $req['Group_ID']]);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => "Join request $status"]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
