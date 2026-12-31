<?php
// api/resource/update.php
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$actor_id = requireAuthenticatedStudent();
$resource_id = $_POST['resource_id'] ?? '';
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$resource_kind = $_POST['resource_kind'] ?? '';

if (!$resource_id || !$title) {
    echo json_encode(['success' => false, 'message' => 'Resource ID and Title are required']);
    exit;
}

try {
    if (!canManageResource($pdo, $actor_id, (int) $resource_id)) {
        echo json_encode(['success' => false, 'message' => 'Only the uploader or group owner can edit this resource']);
        exit;
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("UPDATE RESOURCE SET Title = ?, Description = ? WHERE Resource_ID = ?");
    $stmt->execute([$title, $description ?: null, $resource_id]);

    if ($resource_kind === 'UPLOADED_FILE') {
        $file_url = trim($_POST['file_url'] ?? '');
        $file_type = strtoupper(trim($_POST['file_type'] ?? 'PDF'));
        if ($file_url) {
            $sub = $pdo->prepare("UPDATE UPLOADED_FILE SET File_URL = ?, File_Type = ? WHERE Resource_ID = ?");
            $sub->execute([$file_url, $file_type, $resource_id]);
        }
    } elseif ($resource_kind === 'EXTERNAL_LINK') {
        $url = trim($_POST['url'] ?? '');
        $platform = trim($_POST['platform'] ?? '');
        if ($url && $platform) {
            $sub = $pdo->prepare("UPDATE EXTERNAL_LINK SET URL = ?, Platform = ? WHERE Resource_ID = ?");
            $sub->execute([$url, $platform, $resource_id]);
        }
    }

    if (isset($_POST['group_ids']) && is_array($_POST['group_ids'])) {
        $group_ids = array_values(array_unique(array_filter($_POST['group_ids'], fn($g) => $g !== '')));
        if (!empty($group_ids)) {
            $del = $pdo->prepare("DELETE FROM STUDY_GROUP_RESOURCE WHERE Resource_ID = ?");
            $del->execute([$resource_id]);
            $ins = $pdo->prepare("INSERT INTO STUDY_GROUP_RESOURCE (Group_ID, Resource_ID) VALUES (?, ?)");
            foreach ($group_ids as $gid) {
                $ins->execute([(int)$gid, $resource_id]);
            }
        }
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Resource updated']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
