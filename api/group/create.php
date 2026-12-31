<?php
// api/group/create.php
session_start();
require_once '../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$group_name = trim($_POST['group_name'] ?? '');
$description = trim($_POST['description'] ?? '');
$visibility = $_POST['visibility'] ?? 'Public';
$course_id = $_POST['course_id'] ?? '';
$created_by = trim($_POST['created_by'] ?? ($_SESSION['student_id'] ?? ''));

if (!in_array($visibility, ['Public', 'Private'], true)) {
    $visibility = 'Public';
}

if (!$group_name || !$course_id || !$created_by) {
    echo json_encode(['success' => false, 'message' => 'Group Name, Course, and Creator are required']);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "INSERT INTO STUDY_GROUP (Group_Name, Description, Visibility, Course_ID, Created_By)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$group_name, $description ?: null, $visibility, $course_id, $created_by]);
    $new_group_id = (int) $pdo->lastInsertId();

    // Automatically register the creator as an Active Admin in GROUP_MEMBER
    $stmt2 = $pdo->prepare(
        "INSERT INTO GROUP_MEMBER (Student_ID, Group_ID, Role, Status)
         VALUES (?, ?, 'Admin', 'Active')"
    );
    $stmt2->execute([$created_by, $new_group_id]);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Study group created and creator assigned as Admin', 'group_id' => $new_group_id]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
