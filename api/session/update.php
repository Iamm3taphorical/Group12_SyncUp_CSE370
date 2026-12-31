<?php
// api/session/update.php — Supports full edit OR quick status change (Scheduled / Completed / Cancelled)
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$actor_id = requireAuthenticatedStudent();
$session_id = $_POST['session_id'] ?? '';
if (!$session_id) {
    echo json_encode(['success' => false, 'message' => 'Session ID is required']);
    exit;
}

$status_only = isset($_POST['status']) && !isset($_POST['topic']);

try {
    $sesStmt = $pdo->prepare("SELECT Group_ID FROM STUDY_SESSION WHERE Session_ID = ?");
    $sesStmt->execute([$session_id]);
    $existingGroupId = $sesStmt->fetchColumn();
    if (!$existingGroupId) {
        echo json_encode(['success' => false, 'message' => 'Study session not found']);
        exit;
    }
    if (!isGroupOrSystemAdmin($pdo, $actor_id, (int) $existingGroupId)) {
        echo json_encode(['success' => false, 'message' => 'Only a group admin or system admin can edit this session']);
        exit;
    }

    if ($status_only) {
        $status = $_POST['status'];
        if (!in_array($status, ['Scheduled', 'Completed', 'Cancelled'], true)) {
            echo json_encode(['success' => false, 'message' => 'Invalid status']);
            exit;
        }
        $stmt = $pdo->prepare("UPDATE STUDY_SESSION SET Status = ? WHERE Session_ID = ?");
        $stmt->execute([$status, $session_id]);
        echo json_encode(['success' => true, 'message' => "Session marked as $status"]);
        exit;
    }

    $topic = trim($_POST['topic'] ?? '');
    $date = $_POST['date'] ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $duration = $_POST['duration'] ?? '';
    $platform = trim($_POST['platform'] ?? 'Google Meet');
    $meeting_link = trim($_POST['meeting_link'] ?? '');
    $status = $_POST['status'] ?? 'Scheduled';
    $group_id = $_POST['group_id'] ?? '';

    if (!$topic || !$date || !$start_time || !is_numeric($duration) || (int)$duration <= 0) {
        echo json_encode(['success' => false, 'message' => 'Topic, Date, Start Time, and positive Duration are required']);
        exit;
    }
    if (!in_array($status, ['Scheduled', 'Completed', 'Cancelled'], true)) {
        $status = 'Scheduled';
    }

    if ($group_id) {
        $stmt = $pdo->prepare(
            "UPDATE STUDY_SESSION
             SET Topic = ?, Date = ?, Start_Time = ?, Duration = ?, Meeting_Link = ?, Platform = ?, Status = ?, Group_ID = ?
             WHERE Session_ID = ?"
        );
        $stmt->execute([$topic, $date, $start_time, (int)$duration, $meeting_link ?: null, $platform, $status, $group_id, $session_id]);
    } else {
        $stmt = $pdo->prepare(
            "UPDATE STUDY_SESSION
             SET Topic = ?, Date = ?, Start_Time = ?, Duration = ?, Meeting_Link = ?, Platform = ?, Status = ?
             WHERE Session_ID = ?"
        );
        $stmt->execute([$topic, $date, $start_time, (int)$duration, $meeting_link ?: null, $platform, $status, $session_id]);
    }

    echo json_encode(['success' => true, 'message' => 'Study session updated']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
