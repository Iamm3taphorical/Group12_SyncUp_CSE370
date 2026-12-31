<?php
// api/member/read.php
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

$actor_id = requireAuthenticatedStudent();
$is_sys_admin = isSystemAdmin($actor_id);
$type = $_GET['type'] ?? 'join';
$filter = trim($_GET['filter'] ?? '');

try {
    if ($is_sys_admin) {
        $selectCols =
            "gm.Student_ID AS Student_ID,
             s.Email AS Email,
             CASE WHEN gm.Student_ID = ? THEN 1 ELSE 0 END AS Is_Self,
             1 AS Can_Manage,
             CONCAT(s.FName, ' ', s.LName) AS Student_Name,
             gm.Group_ID, sg.Group_Name, c.Course_Code,
             gm.Role, gm.Status, gm.Joined_At";
        $visibleGroupFilter = "1 = 1";
        $baseParams = [$actor_id];
    } else {
        $isActorGroupAdminExpr = "(
            sg.Created_By = ?
            OR EXISTS (
                SELECT 1 FROM GROUP_MEMBER gm_adm
                WHERE gm_adm.Group_ID = gm.Group_ID
                  AND gm_adm.Student_ID = ?
                  AND gm_adm.Role = 'Admin'
                  AND gm_adm.Status = 'Active'
            )
        )";

        $visibleGroupFilter = "(
            sg.Created_By = ?
            OR EXISTS (
                SELECT 1 FROM GROUP_MEMBER gm_self
                WHERE gm_self.Group_ID = gm.Group_ID
                  AND gm_self.Student_ID = ?
                  AND gm_self.Status = 'Active'
            )
        )";

        $selectCols =
            "CASE WHEN (gm.Student_ID = ? OR $isActorGroupAdminExpr) THEN gm.Student_ID ELSE NULL END AS Student_ID,
             CASE WHEN (gm.Student_ID = ? OR $isActorGroupAdminExpr) THEN s.Email ELSE NULL END AS Email,
             CASE WHEN gm.Student_ID = ? THEN 1 ELSE 0 END AS Is_Self,
             CASE WHEN $isActorGroupAdminExpr THEN 1 ELSE 0 END AS Can_Manage,
             CONCAT(s.FName, ' ', s.LName) AS Student_Name,
             gm.Group_ID, sg.Group_Name, c.Course_Code,
             gm.Role, gm.Status, gm.Joined_At";

        $baseParams = [
            $actor_id, $actor_id, $actor_id, // Student_ID mask
            $actor_id, $actor_id, $actor_id, // Email mask
            $actor_id,                       // Is_Self
            $actor_id, $actor_id,            // Can_Manage
            $actor_id, $actor_id             // visibleGroupFilter
        ];
    }

    if ($type === 'nested') {
        $group_name = $filter ?: 'DB Warriors';
        $stmt = $pdo->prepare(
            "SELECT $selectCols
             FROM GROUP_MEMBER gm
             JOIN STUDENT s ON gm.Student_ID = s.Student_ID
             JOIN STUDY_GROUP sg ON gm.Group_ID = sg.Group_ID
             JOIN COURSE c ON sg.Course_ID = c.Course_ID
             WHERE $visibleGroupFilter
               AND gm.Group_ID IN (SELECT Group_ID FROM STUDY_GROUP WHERE Group_Name LIKE ?)
             ORDER BY FIELD(gm.Role, 'Admin', 'Member'), gm.Joined_At DESC"
        );
        $stmt->execute(array_merge($baseParams, ['%' . $group_name . '%']));
        $data = $stmt->fetchAll();
    } else {
        $stmt = $pdo->prepare(
            "SELECT $selectCols
             FROM GROUP_MEMBER gm
             JOIN STUDENT s ON gm.Student_ID = s.Student_ID
             JOIN STUDY_GROUP sg ON gm.Group_ID = sg.Group_ID
             JOIN COURSE c ON sg.Course_ID = c.Course_ID
             WHERE $visibleGroupFilter
             ORDER BY sg.Group_Name, FIELD(gm.Role, 'Admin', 'Member'), gm.Joined_At DESC"
        );
        $stmt->execute($baseParams);
        $data = $stmt->fetchAll();
    }

    echo json_encode(['success' => true, 'data' => $data]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
