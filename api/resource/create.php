<?php
// api/resource/create.php — Supports Disjoint Subclasses: UPLOADED_FILE or EXTERNAL_LINK + STUDY_GROUP_RESOURCE
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$student_id = requireAuthenticatedStudent();
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$resource_kind = $_POST['resource_kind'] ?? 'UPLOADED_FILE'; // UPLOADED_FILE or EXTERNAL_LINK

// Group IDs can be sent as group_ids[] array or single group_id
$group_ids = $_POST['group_ids'] ?? [];
if (!is_array($group_ids)) {
    $group_ids = $group_ids !== '' ? [$group_ids] : [];
}
if (empty($group_ids) && !empty($_POST['group_id'])) {
    $group_ids = [$_POST['group_id']];
}
$group_ids = array_values(array_unique(array_filter($group_ids, fn($g) => $g !== '')));

if (!$title || !$student_id || empty($group_ids)) {
    echo json_encode(['success' => false, 'message' => 'Title, Uploader, and at least one Study Group are required']);
    exit;
}

if (!in_array($resource_kind, ['UPLOADED_FILE', 'EXTERNAL_LINK'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid resource type']);
    exit;
}

// Prepare subtype inputs before opening DB transaction
$file_url = trim($_POST['file_url'] ?? '');
$file_type = strtoupper(trim($_POST['file_type'] ?? ''));
$ext_url = trim($_POST['url'] ?? '');
$platform = trim($_POST['platform'] ?? '');

if ($resource_kind === 'UPLOADED_FILE') {
    // Support optional local file upload
    if (isset($_FILES['file_upload']) && $_FILES['file_upload']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }
        $origName = basename($_FILES['file_upload']['name']);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowedExt = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'md', 'png', 'jpg', 'jpeg', 'gif', 'zip', 'csv'];
        if (!in_array($ext, $allowedExt, true)) {
            echo json_encode(['success' => false, 'message' => 'Unsupported file extension: .' . $ext]);
            exit;
        }
        $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($origName, PATHINFO_FILENAME));
        $storedName = time() . '_' . $safeBase . '.' . $ext;
        $dest = $uploadDir . DIRECTORY_SEPARATOR . $storedName;
        if (!move_uploaded_file($_FILES['file_upload']['tmp_name'], $dest)) {
            echo json_encode(['success' => false, 'message' => 'Failed to save uploaded file']);
            exit;
        }
        $file_url = '/uploads/' . $storedName;
        if (!$file_type) {
            $file_type = strtoupper($ext);
        }
    }

    if (!$file_url) {
        echo json_encode(['success' => false, 'message' => 'Please upload a file or provide a File URL']);
        exit;
    }
    if (!$file_type) {
        $file_type = 'PDF';
    }
} else {
    if (!$ext_url || !$platform) {
        echo json_encode(['success' => false, 'message' => 'External URL and Platform are required']);
        exit;
    }
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("INSERT INTO RESOURCE (Title, Description, Student_ID) VALUES (?, ?, ?)");
    $stmt->execute([$title, $description ?: null, $student_id]);
    $resource_id = (int) $pdo->lastInsertId();

    if ($resource_kind === 'UPLOADED_FILE') {
        $subStmt = $pdo->prepare("INSERT INTO UPLOADED_FILE (Resource_ID, File_URL, File_Type) VALUES (?, ?, ?)");
        $subStmt->execute([$resource_id, $file_url, $file_type]);
    } else {
        $subStmt = $pdo->prepare("INSERT INTO EXTERNAL_LINK (Resource_ID, URL, Platform) VALUES (?, ?, ?)");
        $subStmt->execute([$resource_id, $ext_url, $platform]);
    }

    $is_sys_admin = isSystemAdmin($student_id);
    $grpAccessStmt = $pdo->prepare(
        "SELECT 1 FROM STUDY_GROUP sg
         WHERE sg.Group_ID = ?
           AND (
               sg.Visibility = 'Public'
               OR sg.Created_By = ?
               OR EXISTS (
                   SELECT 1 FROM GROUP_MEMBER gm
                   WHERE gm.Group_ID = sg.Group_ID
                     AND gm.Student_ID = ?
                     AND gm.Status = 'Active'
               )
           )"
    );
    $linkStmt = $pdo->prepare("INSERT INTO STUDY_GROUP_RESOURCE (Group_ID, Resource_ID) VALUES (?, ?)");
    foreach ($group_ids as $gid) {
        $gidInt = (int) $gid;
        if (!$is_sys_admin) {
            $grpAccessStmt->execute([$gidInt, $student_id, $student_id]);
            if (!$grpAccessStmt->fetchColumn()) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'You can only share resources with public groups or private groups you belong to']);
                exit;
            }
        }
        $linkStmt->execute([$gidInt, $resource_id]);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Resource shared successfully', 'resource_id' => $resource_id]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
