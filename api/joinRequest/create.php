<?php
// api/joinRequest/create.php
session_start();
require_once '../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$student_id = trim($_POST['student_id'] ?? ($_SESSION['student_id'] ?? ''));
$group_id = $_POST['group_id'] ?? '';

if (!$student_id || !$group_id) {
    echo json_encode(['success' => false, 'message' => 'Student and Study Group are required']);
    exit;
}

try {
    // Check group visibility: only Private groups require a join request
    $grpStmt = $pdo->prepare("SELECT Visibility FROM STUDY_GROUP WHERE Group_ID = ?");
    $grpStmt->execute([$group_id]);
    $visibility = $grpStmt->fetchColumn();
    if (!$visibility) {
        echo json_encode(['success' => false, 'message' => 'Study group not found']);
        exit;
    }
    if ($visibility === 'Public') {
        echo json_encode(['success' => false, 'message' => 'Public groups do not require a join request — you can join directly.']);
        exit;
    }

    // Check if already a member
    $checkMem = $pdo->prepare("SELECT 1 FROM GROUP_MEMBER WHERE Student_ID = ? AND Group_ID = ? AND Status = 'Active'");
    $checkMem->execute([$student_id, $group_id]);
    if ($checkMem->fetchColumn()) {
        echo json_encode(['success' => false, 'message' => 'Student is already an active member of this group']);
        exit;
    }

    // Check existing request
    $checkReq = $pdo->prepare("SELECT Request_ID, Status FROM JOIN_REQUEST WHERE Student_ID = ? AND Group_ID = ?");
    $checkReq->execute([$student_id, $group_id]);
    $existing = $checkReq->fetch();
    if ($existing) {
        if ($existing['Status'] === 'Pending') {
            echo json_encode(['success' => false, 'message' => 'A pending join request already exists for this group']);
            exit;
        }
        // Re-open rejected/old request as Pending
        $upd = $pdo->prepare("UPDATE JOIN_REQUEST SET Status = 'Pending', Request_Date = CURRENT_TIMESTAMP WHERE Request_ID = ?");
        $upd->execute([$existing['Request_ID']]);
        echo json_encode(['success' => true, 'message' => 'Join request re-submitted']);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO JOIN_REQUEST (Student_ID, Group_ID, Status) VALUES (?, ?, 'Pending')");
    $stmt->execute([$student_id, $group_id]);
    echo json_encode(['success' => true, 'message' => 'Join request sent']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
