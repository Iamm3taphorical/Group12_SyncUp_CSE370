<?php
// api/resource/delete.php
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$actor_id = requireAuthenticatedStudent();
$resource_id = $_POST['resource_id'] ?? '';
if (!$resource_id) {
    echo json_encode(['success' => false, 'message' => 'Resource ID is required']);
    exit;
}

try {
    if (!canManageResource($pdo, $actor_id, (int) $resource_id)) {
        echo json_encode(['success' => false, 'message' => 'Only the uploader or group owner can delete this resource']);
        exit;
    }

    // ON DELETE CASCADE automatically removes subtype row (UPLOADED_FILE/EXTERNAL_LINK) and STUDY_GROUP_RESOURCE rows
    $stmt = $pdo->prepare("DELETE FROM RESOURCE WHERE Resource_ID = ?");
    $stmt->execute([$resource_id]);
    echo json_encode(['success' => true, 'message' => 'Resource deleted']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
