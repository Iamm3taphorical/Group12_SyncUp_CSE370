<?php
// api/group/read.php
require_once '../../config/db.php';
header('Content-Type: application/json');

$type = $_GET['type'] ?? 'join';
$filter = trim($_GET['filter'] ?? '');

try {
    if ($type === 'join') {
        $stmt = $pdo->query(
            "SELECT sg.Group_ID, sg.Group_Name, sg.Description, sg.Visibility, sg.Created_At,
                    sg.Course_ID, c.Course_Code, c.Course_Name,
                    sg.Created_By, CONCAT(s.FName, ' ', s.LName) AS Creator_Name,
                    COUNT(DISTINCT CASE WHEN gm.Status = 'Active' THEN gm.Student_ID END) AS Member_Count,
                    COUNT(DISTINCT sgr.Resource_ID) AS Resource_Count
             FROM STUDY_GROUP sg
             JOIN COURSE c ON sg.Course_ID = c.Course_ID
             JOIN STUDENT s ON sg.Created_By = s.Student_ID
             LEFT JOIN GROUP_MEMBER gm ON sg.Group_ID = gm.Group_ID
             LEFT JOIN STUDY_GROUP_RESOURCE sgr ON sg.Group_ID = sgr.Group_ID
             GROUP BY sg.Group_ID
             ORDER BY sg.Created_At DESC"
        );
        $data = $stmt->fetchAll();
    } elseif ($type === 'nested') {
        $course_query = $filter ?: 'Database Systems';
        $stmt = $pdo->prepare(
            "SELECT sg.Group_ID, sg.Group_Name, sg.Description, sg.Visibility, sg.Created_At,
                    sg.Course_ID, c.Course_Code, c.Course_Name,
                    sg.Created_By, CONCAT(s.FName, ' ', s.LName) AS Creator_Name
             FROM STUDY_GROUP sg
             JOIN COURSE c ON sg.Course_ID = c.Course_ID
             JOIN STUDENT s ON sg.Created_By = s.Student_ID
             WHERE sg.Course_ID IN (
                 SELECT Course_ID FROM COURSE WHERE Course_Name LIKE ? OR Course_Code LIKE ?
             )
             ORDER BY sg.Created_At DESC"
        );
        $like = '%' . $course_query . '%';
        $stmt->execute([$like, $like]);
        $data = $stmt->fetchAll();
    } else {
        $stmt = $pdo->query("SELECT * FROM STUDY_GROUP ORDER BY Group_ID DESC");
        $data = $stmt->fetchAll();
    }

    echo json_encode(['success' => true, 'data' => $data]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
