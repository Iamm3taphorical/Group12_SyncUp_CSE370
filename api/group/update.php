<?php
// api/group/update.php
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$actor_id = requireAuthenticatedStudent();
$group_id = $_POST['group_id'] ?? '';
$group_name = trim($_POST['group_name'] ?? '');
$description = trim($_POST['description'] ?? '');
$visibility = $_POST['visibility'] ?? 'Public';
$course_id = $_POST['course_id'] ?? '';

if (!$group_id || !$group_name || !$course_id) {
    echo json_encode(['success' => false, 'message' => 'Group ID, Group Name, and Course are required']);
    exit;
}
if (!in_array($visibility, ['Public', 'Private'], true)) {
    echo json_encode(['success' => false, 'message' => 'Visibility must be Public or Private']);
    exit;
}

try {
    if (!isGroupOrSystemAdmin($pdo, $actor_id, (int) $group_id)) {
        echo json_encode(['success' => false, 'message' => 'Only a group admin can edit this study group']);
        exit;
    }

    $stmt = $pdo->prepare(
        "UPDATE STUDY_GROUP
         SET Group_Name = ?, Description = ?, Visibility = ?, Course_ID = ?
         WHERE Group_ID = ?"
    );
    $stmt->execute([$group_name, $description ?: null, $visibility, $course_id, $group_id]);
    echo json_encode(['success' => true, 'message' => 'Study group updated']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
