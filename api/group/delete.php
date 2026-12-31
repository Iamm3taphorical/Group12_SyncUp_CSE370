<?php
// api/group/delete.php
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$actor_id = requireAuthenticatedStudent();
$group_id = $_POST['group_id'] ?? '';
if (!$group_id) {
    echo json_encode(['success' => false, 'message' => 'Group ID is required']);
    exit;
}

try {
    if (!isGroupOrSystemAdmin($pdo, $actor_id, (int) $group_id)) {
        echo json_encode(['success' => false, 'message' => 'Only a group admin can delete this study group']);
        exit;
    }

    $stmt = $pdo->prepare("DELETE FROM STUDY_GROUP WHERE Group_ID = ?");
    $stmt->execute([$group_id]);
    echo json_encode(['success' => true, 'message' => 'Study group deleted']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
