<?php
// api/joinRequest/read.php
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

$actor_id = requireAuthenticatedStudent();
$is_sys_admin = isSystemAdmin($actor_id);
$type = $_GET['type'] ?? 'join';
$filter = trim($_GET['filter'] ?? '');
$scope = $_GET['scope'] ?? 'admin';

try {
    if ($scope === 'own') {
        $stmt = $pdo->prepare(
            "SELECT jr.Request_ID, jr.Request_Date, jr.Status, jr.Group_ID, sg.Group_Name
             FROM JOIN_REQUEST jr
             JOIN STUDY_GROUP sg ON jr.Group_ID = sg.Group_ID
             WHERE jr.Student_ID = ?
             ORDER BY jr.Request_Date DESC"
        );
        $stmt->execute([$actor_id]);
        $data = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $data]);
        exit;
    }

    // System Admin sees all join requests across all groups with unmasked PII;
    // regular users only see join requests for groups where they are owner or active Admin
    $adminFilter = $is_sys_admin
        ? "1 = 1"
        : "(
            sg.Created_By = ?
            OR EXISTS (
                SELECT 1 FROM GROUP_MEMBER gm
                WHERE gm.Group_ID = jr.Group_ID
                  AND gm.Student_ID = ?
                  AND gm.Role = 'Admin'
                  AND gm.Status = 'Active'
            )
        )";
    $adminParams = $is_sys_admin ? [] : [$actor_id, $actor_id];
    $selectCols = $is_sys_admin
        ? "jr.Request_ID, jr.Request_Date, jr.Status, jr.Student_ID, s.Email,
           1 AS Can_Manage,
           CONCAT(s.FName, ' ', s.LName) AS Student_Name,
           jr.Group_ID, sg.Group_Name, c.Course_Code"
        : "jr.Request_ID, jr.Request_Date, jr.Status,
           1 AS Can_Manage,
           CONCAT(s.FName, ' ', s.LName) AS Student_Name,
           jr.Group_ID, sg.Group_Name, c.Course_Code";

    if ($type === 'nested') {
        $group_name = $filter ?: 'DB Warriors';
        $stmt = $pdo->prepare(
            "SELECT $selectCols
             FROM JOIN_REQUEST jr
             JOIN STUDENT s ON jr.Student_ID = s.Student_ID
             JOIN STUDY_GROUP sg ON jr.Group_ID = sg.Group_ID
             JOIN COURSE c ON sg.Course_ID = c.Course_ID
             WHERE $adminFilter
               AND jr.Group_ID IN (SELECT Group_ID FROM STUDY_GROUP WHERE Group_Name LIKE ?)
             ORDER BY FIELD(jr.Status, 'Pending', 'Accepted', 'Rejected'), jr.Request_Date DESC"
        );
        $stmt->execute(array_merge($adminParams, ['%' . $group_name . '%']));
        $data = $stmt->fetchAll();
    } else {
        $stmt = $pdo->prepare(
            "SELECT $selectCols
             FROM JOIN_REQUEST jr
             JOIN STUDENT s ON jr.Student_ID = s.Student_ID
             JOIN STUDY_GROUP sg ON jr.Group_ID = sg.Group_ID
             JOIN COURSE c ON sg.Course_ID = c.Course_ID
             WHERE $adminFilter
             ORDER BY FIELD(jr.Status, 'Pending', 'Accepted', 'Rejected'), jr.Request_Date DESC"
        );
        $stmt->execute($adminParams);
        $data = $stmt->fetchAll();
    }

    echo json_encode(['success' => true, 'data' => $data]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
