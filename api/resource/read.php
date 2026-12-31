<?php
// api/resource/read.php
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

$actor_id = requireAuthenticatedStudent();
$is_sys_admin = isSystemAdmin($actor_id);
$type = $_GET['type'] ?? 'join';
$filter = trim($_GET['filter'] ?? '');

try {
    if ($is_sys_admin) {
        $groupVisibleCond = "1 = 1";
        $resourceVisibleCond = "1 = 1";
        $baseSelect =
            "SELECT r.Resource_ID, r.Title, r.Description, r.Uploaded_At,
                    r.Student_ID AS Student_ID,
                    1 AS Can_Manage,
                    CONCAT(s.FName, ' ', s.LName) AS Uploader_Name,
                    CASE
                        WHEN uf.Resource_ID IS NOT NULL THEN 'UPLOADED_FILE'
                        WHEN el.Resource_ID IS NOT NULL THEN 'EXTERNAL_LINK'
                        ELSE 'UNKNOWN'
                    END AS Resource_Kind,
                    uf.File_URL, uf.File_Type,
                    el.URL AS External_URL, el.Platform,
                    GROUP_CONCAT(DISTINCT sg.Group_ID ORDER BY sg.Group_ID SEPARATOR ',') AS Group_IDs,
                    GROUP_CONCAT(DISTINCT sg.Group_Name ORDER BY sg.Group_Name SEPARATOR ', ') AS Shared_Groups
             FROM RESOURCE r
             JOIN STUDENT s ON r.Student_ID = s.Student_ID
             LEFT JOIN UPLOADED_FILE uf ON r.Resource_ID = uf.Resource_ID
             LEFT JOIN EXTERNAL_LINK el ON r.Resource_ID = el.Resource_ID
             LEFT JOIN STUDY_GROUP_RESOURCE sgr ON r.Resource_ID = sgr.Resource_ID
             LEFT JOIN STUDY_GROUP sg ON sgr.Group_ID = sg.Group_ID";
        $baseParams = [];
        $nestedExtraParams = [];
    } else {
        $groupVisibleCond = "(
            sg.Visibility = 'Public'
            OR sg.Created_By = ?
            OR EXISTS (
                SELECT 1 FROM GROUP_MEMBER gm_v
                WHERE gm_v.Group_ID = sg.Group_ID
                  AND gm_v.Student_ID = ?
                  AND gm_v.Status = 'Active'
            )
        )";

        $resourceVisibleCond = "(
            r.Student_ID = ?
            OR EXISTS (
                SELECT 1
                FROM STUDY_GROUP_RESOURCE sgr_vis
                JOIN STUDY_GROUP sg ON sgr_vis.Group_ID = sg.Group_ID
                WHERE sgr_vis.Resource_ID = r.Resource_ID
                  AND $groupVisibleCond
            )
        )";

        $baseSelect =
            "SELECT r.Resource_ID, r.Title, r.Description, r.Uploaded_At,
                    CASE WHEN r.Student_ID = ? THEN r.Student_ID ELSE NULL END AS Student_ID,
                    CASE WHEN (
                        r.Student_ID = ?
                        OR EXISTS (
                            SELECT 1 FROM STUDY_GROUP_RESOURCE sgr_o
                            JOIN STUDY_GROUP sg_o ON sgr_o.Group_ID = sg_o.Group_ID
                            WHERE sgr_o.Resource_ID = r.Resource_ID AND sg_o.Created_By = ?
                        )
                    ) THEN 1 ELSE 0 END AS Can_Manage,
                    CONCAT(s.FName, ' ', s.LName) AS Uploader_Name,
                    CASE
                        WHEN uf.Resource_ID IS NOT NULL THEN 'UPLOADED_FILE'
                        WHEN el.Resource_ID IS NOT NULL THEN 'EXTERNAL_LINK'
                        ELSE 'UNKNOWN'
                    END AS Resource_Kind,
                    uf.File_URL, uf.File_Type,
                    el.URL AS External_URL, el.Platform,
                    GROUP_CONCAT(DISTINCT CASE WHEN $groupVisibleCond THEN sg.Group_ID END ORDER BY sg.Group_ID SEPARATOR ',') AS Group_IDs,
                    GROUP_CONCAT(DISTINCT CASE WHEN $groupVisibleCond THEN sg.Group_Name END ORDER BY sg.Group_Name SEPARATOR ', ') AS Shared_Groups
             FROM RESOURCE r
             JOIN STUDENT s ON r.Student_ID = s.Student_ID
             LEFT JOIN UPLOADED_FILE uf ON r.Resource_ID = uf.Resource_ID
             LEFT JOIN EXTERNAL_LINK el ON r.Resource_ID = el.Resource_ID
             LEFT JOIN STUDY_GROUP_RESOURCE sgr ON r.Resource_ID = sgr.Resource_ID
             LEFT JOIN STUDY_GROUP sg ON sgr.Group_ID = sg.Group_ID";

        $baseParams = [
            $actor_id,            // Student_ID mask
            $actor_id, $actor_id, // Can_Manage
            $actor_id, $actor_id, // Group_IDs visible
            $actor_id, $actor_id, // Shared_Groups visible
            $actor_id,            // resourceVisibleCond uploader
            $actor_id, $actor_id  // resourceVisibleCond group
        ];
        $nestedExtraParams = [$actor_id, $actor_id];
    }

    if ($type === 'files') {
        $stmt = $pdo->prepare(
            $baseSelect . " WHERE $resourceVisibleCond AND uf.Resource_ID IS NOT NULL GROUP BY r.Resource_ID ORDER BY r.Uploaded_At DESC"
        );
        $stmt->execute($baseParams);
        $data = $stmt->fetchAll();
    } elseif ($type === 'links') {
        $stmt = $pdo->prepare(
            $baseSelect . " WHERE $resourceVisibleCond AND el.Resource_ID IS NOT NULL GROUP BY r.Resource_ID ORDER BY r.Uploaded_At DESC"
        );
        $stmt->execute($baseParams);
        $data = $stmt->fetchAll();
    } elseif ($type === 'nested') {
        $group_name = $filter ?: 'DB Warriors';
        $stmt = $pdo->prepare(
            $baseSelect .
            " WHERE $resourceVisibleCond
                AND r.Resource_ID IN (
                    SELECT sgr_f.Resource_ID
                    FROM STUDY_GROUP_RESOURCE sgr_f
                    JOIN STUDY_GROUP sg ON sgr_f.Group_ID = sg.Group_ID
                    WHERE sg.Group_Name LIKE ? AND $groupVisibleCond
                )
              GROUP BY r.Resource_ID
              ORDER BY r.Uploaded_At DESC"
        );
        $stmt->execute(array_merge($baseParams, ['%' . $group_name . '%'], $nestedExtraParams));
        $data = $stmt->fetchAll();
    } else {
        $stmt = $pdo->prepare($baseSelect . " WHERE $resourceVisibleCond GROUP BY r.Resource_ID ORDER BY r.Uploaded_At DESC");
        $stmt->execute($baseParams);
        $data = $stmt->fetchAll();
    }

    echo json_encode(['success' => true, 'data' => $data]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
