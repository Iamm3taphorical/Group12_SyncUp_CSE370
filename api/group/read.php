<?php
// api/group/read.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

$actor_id = (string) ($_SESSION['student_id'] ?? '');
$is_sys_admin = isSystemAdmin($actor_id) ? 1 : 0;
$type = $_GET['type'] ?? 'join';
$filter = trim($_GET['filter'] ?? '');

try {
    $canManageExpr = "CASE WHEN (
        ? = 1
        OR sg.Created_By = ?
        OR EXISTS (
            SELECT 1 FROM GROUP_MEMBER gm_adm
            WHERE gm_adm.Group_ID = sg.Group_ID
              AND gm_adm.Student_ID = ?
              AND gm_adm.Role = 'Admin'
              AND gm_adm.Status = 'Active'
        )
    ) THEN 1 ELSE 0 END";
    $permParams = [$is_sys_admin, $actor_id, $actor_id, $is_sys_admin, $actor_id, $actor_id];

    if ($type === 'join') {
        $stmt = $pdo->prepare(
            "SELECT sg.Group_ID, sg.Group_Name, sg.Description, sg.Visibility, sg.Created_At,
                    sg.Course_ID, c.Course_Code, c.Course_Name,
                    sg.Created_By, CONCAT(s.FName, ' ', s.LName) AS Creator_Name,
                    $canManageExpr AS Is_Admin,
                    $canManageExpr AS Can_Manage,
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
        $stmt->execute($permParams);
        $data = $stmt->fetchAll();
    } elseif ($type === 'nested') {
        $course_query = $filter ?: 'Database Systems';
        $stmt = $pdo->prepare(
            "SELECT sg.Group_ID, sg.Group_Name, sg.Description, sg.Visibility, sg.Created_At,
                    sg.Course_ID, c.Course_Code, c.Course_Name,
                    sg.Created_By, CONCAT(s.FName, ' ', s.LName) AS Creator_Name,
                    $canManageExpr AS Is_Admin,
                    $canManageExpr AS Can_Manage
             FROM STUDY_GROUP sg
             JOIN COURSE c ON sg.Course_ID = c.Course_ID
             JOIN STUDENT s ON sg.Created_By = s.Student_ID
             WHERE sg.Course_ID IN (
                 SELECT Course_ID FROM COURSE WHERE Course_Name LIKE ? OR Course_Code LIKE ?
             )
             ORDER BY sg.Created_At DESC"
        );
        $like = '%' . $course_query . '%';
        $stmt->execute(array_merge($permParams, [$like, $like]));
        $data = $stmt->fetchAll();
    } else {
        $stmt = $pdo->prepare(
            "SELECT sg.*,
                    $canManageExpr AS Is_Admin,
                    $canManageExpr AS Can_Manage
             FROM STUDY_GROUP sg
             ORDER BY sg.Group_ID DESC"
        );
        $stmt->execute($permParams);
        $data = $stmt->fetchAll();
    }

    echo json_encode(['success' => true, 'data' => $data]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
