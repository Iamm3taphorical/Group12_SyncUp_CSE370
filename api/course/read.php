<?php
// api/course/read.php
require_once '../../config/db.php';
header('Content-Type: application/json');

$type = $_GET['type'] ?? 'join';
$filter = trim($_GET['filter'] ?? '');

try {
    if ($type === 'join') {
        $stmt = $pdo->query(
            "SELECT c.Course_ID, c.Course_Code, c.Course_Name, c.Credits,
                    COUNT(DISTINCT e.Student_ID) AS Enrolled_Students,
                    COUNT(DISTINCT sg.Group_ID) AS Study_Groups
             FROM COURSE c
             LEFT JOIN ENROLLMENT e ON c.Course_ID = e.Course_ID
             LEFT JOIN STUDY_GROUP sg ON c.Course_ID = sg.Course_ID
             GROUP BY c.Course_ID
             ORDER BY c.Course_Code"
        );
        $data = $stmt->fetchAll();
    } elseif ($type === 'nested') {
        $student_id = $filter ?: '2021001';
        $stmt = $pdo->prepare(
            "SELECT Course_ID, Course_Code, Course_Name, Credits
             FROM COURSE
             WHERE Course_ID IN (SELECT Course_ID FROM ENROLLMENT WHERE Student_ID = ?)
             ORDER BY Course_Code"
        );
        $stmt->execute([$student_id]);
        $data = $stmt->fetchAll();
    } else {
        $stmt = $pdo->query("SELECT Course_ID, Course_Code, Course_Name, Credits FROM COURSE ORDER BY Course_Code");
        $data = $stmt->fetchAll();
    }

    echo json_encode(['success' => true, 'data' => $data]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
