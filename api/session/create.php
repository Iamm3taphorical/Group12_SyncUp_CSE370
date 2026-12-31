<?php
// api/session/create.php
session_start();
require_once '../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$group_id = $_POST['group_id'] ?? '';
$student_id = trim($_POST['student_id'] ?? ($_SESSION['student_id'] ?? ''));
$topic = trim($_POST['topic'] ?? '');
$date = $_POST['date'] ?? '';
$start_time = $_POST['start_time'] ?? '';
$duration = $_POST['duration'] ?? '';
$platform = trim($_POST['platform'] ?? 'Google Meet');
$meeting_link = trim($_POST['meeting_link'] ?? '');

if (!$group_id || !$student_id || !$topic || !$date || !$start_time || !is_numeric($duration) || (int)$duration <= 0) {
    echo json_encode(['success' => false, 'message' => 'Group, Scheduler, Topic, Date, Start Time, and positive Duration are required']);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "INSERT INTO STUDY_SESSION (Topic, Date, Start_Time, Duration, Meeting_Link, Platform, Status, Student_ID, Group_ID)
         VALUES (?, ?, ?, ?, ?, ?, 'Scheduled', ?, ?)"
    );
    $stmt->execute([$topic, $date, $start_time, (int)$duration, $meeting_link ?: null, $platform ?: 'Google Meet', $student_id, $group_id]);
    echo json_encode(['success' => true, 'message' => 'Study session scheduled']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
