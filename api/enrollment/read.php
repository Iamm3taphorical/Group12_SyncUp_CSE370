<?php
// api/enrollment/read.php
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

$actor_id = requireAuthenticatedStudent();
$is_sys_admin = isSystemAdmin($actor_id) ? 1 : 0;
$type = $_GET['type'] ?? 'join';
$filter = trim($_GET['filter'] ?? '');

try {
    $studentCols =
        "CASE WHEN (? = 1 OR e.Student_ID = ?) THEN e.Student_ID ELSE NULL END AS Student_ID,
         CASE WHEN e.Student_ID = ? THEN 1 ELSE 0 END AS Is_Self,
         CASE WHEN (? = 1 OR e.Student_ID = ?) THEN 1 ELSE 0 END AS Can_Manage,
         CONCAT(s.FName, ' ', s.LName) AS Student_Name";

    $baseParams = [$is_sys_admin, $actor_id, $actor_id, $is_sys_admin, $actor_id];

    if ($type === 'join') {
        $stmt = $pdo->prepare(
            "SELECT $studentCols,
                    e.Course_ID, c.Course_Code, c.Course_Name, c.Credits
             FROM ENROLLMENT e
             JOIN STUDENT s ON e.Student_ID = s.Student_ID
             JOIN COURSE c ON e.Course_ID = c.Course_ID
             ORDER BY c.Course_Code, Is_Self DESC, s.FName, s.LName"
        );
        $stmt->execute($baseParams);
        $data = $stmt->fetchAll();
    } elseif ($type === 'nested') {
        $course_code = $filter ?: 'CSE370';
        $stmt = $pdo->prepare(
            "SELECT $studentCols,
                    e.Course_ID, c.Course_Code, c.Course_Name, c.Credits
             FROM ENROLLMENT e
             JOIN STUDENT s ON e.Student_ID = s.Student_ID
             JOIN COURSE c ON e.Course_ID = c.Course_ID
             WHERE e.Course_ID = (SELECT Course_ID FROM COURSE WHERE Course_Code = ?)
             ORDER BY Is_Self DESC, s.FName, s.LName"
        );
        $stmt->execute(array_merge($baseParams, [$course_code]));
        $data = $stmt->fetchAll();
    } else {
        $stmt = $pdo->prepare(
            "SELECT CASE WHEN (? = 1 OR e.Student_ID = ?) THEN e.Student_ID ELSE NULL END AS Student_ID,
                    CASE WHEN e.Student_ID = ? THEN 1 ELSE 0 END AS Is_Self,
                    CASE WHEN (? = 1 OR e.Student_ID = ?) THEN 1 ELSE 0 END AS Can_Manage,
                    e.Course_ID
             FROM ENROLLMENT e
             ORDER BY e.Course_ID"
        );
        $stmt->execute($baseParams);
        $data = $stmt->fetchAll();
    }

    echo json_encode(['success' => true, 'data' => $data]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
