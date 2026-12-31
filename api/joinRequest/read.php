<?php
// api/joinRequest/read.php
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

$actor_id = requireAuthenticatedStudent();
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

    // Only show join requests for groups where the logged-in user is group owner or active Admin
    $adminFilter = "(
        sg.Created_By = ?
        OR EXISTS (
            SELECT 1 FROM GROUP_MEMBER gm
            WHERE gm.Group_ID = jr.Group_ID
              AND gm.Student_ID = ?
              AND gm.Role = 'Admin'
              AND gm.Status = 'Active'
        )
    )";

    if ($type === 'nested') {
        $group_name = $filter ?: 'DB Warriors';
        $stmt = $pdo->prepare(
            "SELECT jr.Request_ID, jr.Request_Date, jr.Status,
                    CONCAT(s.FName, ' ', s.LName) AS Student_Name,
                    jr.Group_ID, sg.Group_Name, c.Course_Code
             FROM JOIN_REQUEST jr
             JOIN STUDENT s ON jr.Student_ID = s.Student_ID
             JOIN STUDY_GROUP sg ON jr.Group_ID = sg.Group_ID
             JOIN COURSE c ON sg.Course_ID = c.Course_ID
             WHERE $adminFilter
               AND jr.Group_ID IN (SELECT Group_ID FROM STUDY_GROUP WHERE Group_Name LIKE ?)
             ORDER BY FIELD(jr.Status, 'Pending', 'Accepted', 'Rejected'), jr.Request_Date DESC"
        );
        $stmt->execute([$actor_id, $actor_id, '%' . $group_name . '%']);
        $data = $stmt->fetchAll();
    } else {
        $stmt = $pdo->prepare(
            "SELECT jr.Request_ID, jr.Request_Date, jr.Status,
                    CONCAT(s.FName, ' ', s.LName) AS Student_Name,
                    jr.Group_ID, sg.Group_Name, c.Course_Code
             FROM JOIN_REQUEST jr
             JOIN STUDENT s ON jr.Student_ID = s.Student_ID
             JOIN STUDY_GROUP sg ON jr.Group_ID = sg.Group_ID
             JOIN COURSE c ON sg.Course_ID = c.Course_ID
             WHERE $adminFilter
             ORDER BY FIELD(jr.Status, 'Pending', 'Accepted', 'Rejected'), jr.Request_Date DESC"
        );
        $stmt->execute([$actor_id, $actor_id]);
        $data = $stmt->fetchAll();
    }

    echo json_encode(['success' => true, 'data' => $data]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
