<?php
// api/session/read.php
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
            WHERE gm_adm.Group_ID = ss.Group_ID
              AND gm_adm.Student_ID = ?
              AND gm_adm.Role = 'Admin'
              AND gm_adm.Status = 'Active'
        )
    ) THEN 1 ELSE 0 END AS Can_Manage";
    $permParams = [$is_sys_admin, $actor_id, $actor_id];

    $baseQuery =
        "SELECT ss.Session_ID, ss.Topic, ss.Date, ss.Start_Time, ss.Duration,
                ss.Meeting_Link, ss.Platform, ss.Status,
                $canManageExpr,
                CONCAT(s.FName, ' ', s.LName) AS Scheduled_By,
                ss.Group_ID, sg.Group_Name, c.Course_Code
         FROM STUDY_SESSION ss
         JOIN STUDY_GROUP sg ON ss.Group_ID = sg.Group_ID
         JOIN COURSE c ON sg.Course_ID = c.Course_ID
         JOIN STUDENT s ON ss.Student_ID = s.Student_ID";

    if ($type === 'join') {
        $stmt = $pdo->prepare(
            "$baseQuery
             ORDER BY FIELD(ss.Status, 'Scheduled', 'Completed', 'Cancelled'), ss.Date ASC, ss.Start_Time ASC"
        );
        $stmt->execute($permParams);
        $data = $stmt->fetchAll();
    } elseif ($type === 'nested') {
        $group_name = $filter ?: 'DB Warriors';
        $stmt = $pdo->prepare(
            "$baseQuery
             WHERE ss.Group_ID IN (SELECT Group_ID FROM STUDY_GROUP WHERE Group_Name LIKE ?)
             ORDER BY ss.Date ASC, ss.Start_Time ASC"
        );
        $stmt->execute(array_merge($permParams, ['%' . $group_name . '%']));
        $data = $stmt->fetchAll();
    } else {
        $stmt = $pdo->prepare(
            "$baseQuery
             ORDER BY ss.Date ASC, ss.Start_Time ASC"
        );
        $stmt->execute($permParams);
        $data = $stmt->fetchAll();
    }

    echo json_encode(['success' => true, 'data' => $data]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
