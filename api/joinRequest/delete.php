<?php
// api/joinRequest/delete.php
require_once '../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$request_id = $_POST['request_id'] ?? '';
if (!$request_id) {
    echo json_encode(['success' => false, 'message' => 'Request ID required']);
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM JOIN_REQUEST WHERE Request_ID = ?");
    $stmt->execute([$request_id]);
    echo json_encode(['success' => true, 'message' => 'Join request deleted']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
