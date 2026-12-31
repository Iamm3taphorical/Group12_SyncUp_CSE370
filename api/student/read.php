<?php
// api/student/read.php
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

$actor_id = requireAuthenticatedStudent();
$is_sys_admin = isSystemAdmin($actor_id) ? 1 : 0;
$type = $_GET['type'] ?? 'all';
$filter = trim($_GET['filter'] ?? '');

try {
    $identityCols =
        "CASE WHEN (? = 1 OR s.Student_ID = ?) THEN s.Student_ID ELSE NULL END AS Student_ID,
         CASE WHEN s.Student_ID = ? THEN 1 ELSE 0 END AS Is_Self,
         CASE WHEN (? = 1 OR s.Student_ID = ?) THEN 1 ELSE 0 END AS Can_Manage,
         s.FName, s.LName, CONCAT(s.FName, ' ', s.LName) AS Full_Name,
         CASE WHEN (? = 1 OR s.Student_ID = ?) THEN s.Email ELSE NULL END AS Email,
         CASE WHEN (? = 1 OR s.Student_ID = ?) THEN s.Phone ELSE NULL END AS Phone";

    $idParams = [
        $is_sys_admin, $actor_id, // Student_ID
        $actor_id,                // Is_Self
        $is_sys_admin, $actor_id, // Can_Manage
        $is_sys_admin, $actor_id, // Email
        $is_sys_admin, $actor_id  // Phone
    ];

    if ($type === 'join') {
        $stmt = $pdo->prepare(
            "SELECT $identityCols,
                    GROUP_CONCAT(DISTINCT c.Course_Code ORDER BY c.Course_Code SEPARATOR ', ') AS Enrolled_Courses,
                    COUNT(DISTINCT gm.Group_ID) AS Group_Count
             FROM STUDENT s
             LEFT JOIN ENROLLMENT e ON s.Student_ID = e.Student_ID
             LEFT JOIN COURSE c ON e.Course_ID = c.Course_ID
             LEFT JOIN GROUP_MEMBER gm ON s.Student_ID = gm.Student_ID AND gm.Status = 'Active'
             GROUP BY s.Student_ID
             ORDER BY Is_Self DESC, s.FName, s.LName"
        );
        $stmt->execute($idParams);
        $data = $stmt->fetchAll();
    } elseif ($type === 'nested') {
        $course_code = $filter ?: 'CSE370';
        $stmt = $pdo->prepare(
            "SELECT $identityCols,
                    GROUP_CONCAT(DISTINCT c.Course_Code ORDER BY c.Course_Code SEPARATOR ', ') AS Enrolled_Courses,
                    COUNT(DISTINCT gm.Group_ID) AS Group_Count
             FROM STUDENT s
             LEFT JOIN ENROLLMENT e ON s.Student_ID = e.Student_ID
             LEFT JOIN COURSE c ON e.Course_ID = c.Course_ID
             LEFT JOIN GROUP_MEMBER gm ON s.Student_ID = gm.Student_ID AND gm.Status = 'Active'
             WHERE s.Student_ID IN (
                 SELECT Student_ID FROM ENROLLMENT
                 WHERE Course_ID = (SELECT Course_ID FROM COURSE WHERE Course_Code = ?)
             )
             GROUP BY s.Student_ID
             ORDER BY Is_Self DESC, s.FName, s.LName"
        );
        $stmt->execute(array_merge($idParams, [$course_code]));
        $data = $stmt->fetchAll();
    } else {
        $stmt = $pdo->prepare(
            "SELECT $identityCols
             FROM STUDENT s
             ORDER BY Is_Self DESC, s.FName, s.LName"
        );
        $stmt->execute($idParams);
        $data = $stmt->fetchAll();
    }

    echo json_encode(['success' => true, 'data' => $data]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
