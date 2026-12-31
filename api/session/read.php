<?php
// api/session/read.php
require_once '../../config/db.php';
header('Content-Type: application/json');

$type = $_GET['type'] ?? 'join';
$filter = trim($_GET['filter'] ?? '');

try {
    $baseQuery =
        "SELECT ss.Session_ID, ss.Topic, ss.Date, ss.Start_Time, ss.Duration,
                ss.Meeting_Link, ss.Platform, ss.Status,
                CONCAT(s.FName, ' ', s.LName) AS Scheduled_By,
                ss.Group_ID, sg.Group_Name, c.Course_Code
         FROM STUDY_SESSION ss
         JOIN STUDY_GROUP sg ON ss.Group_ID = sg.Group_ID
         JOIN COURSE c ON sg.Course_ID = c.Course_ID
         JOIN STUDENT s ON ss.Student_ID = s.Student_ID";

    if ($type === 'join') {
        $stmt = $pdo->query(
            "$baseQuery
             ORDER BY FIELD(ss.Status, 'Scheduled', 'Completed', 'Cancelled'), ss.Date ASC, ss.Start_Time ASC"
        );
        $data = $stmt->fetchAll();
    } elseif ($type === 'nested') {
        $group_name = $filter ?: 'DB Warriors';
        $stmt = $pdo->prepare(
            "$baseQuery
             WHERE ss.Group_ID IN (SELECT Group_ID FROM STUDY_GROUP WHERE Group_Name LIKE ?)
             ORDER BY ss.Date ASC, ss.Start_Time ASC"
        );
        $stmt->execute(['%' . $group_name . '%']);
        $data = $stmt->fetchAll();
    } else {
        $stmt = $pdo->query(
            "$baseQuery
             ORDER BY ss.Date ASC, ss.Start_Time ASC"
        );
        $data = $stmt->fetchAll();
    }

    echo json_encode(['success' => true, 'data' => $data]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
