<?php
// api/dashboard/stats.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config/db.php';
require_once '../../config/auth_helper.php';
header('Content-Type: application/json');

$student_id = $_SESSION['student_id'] ?? null;
$is_sys_admin = isSystemAdmin($student_id);

try {
    $pendingCount = 0;
    $visibleResourcesCount = 0;
    $visibleFilesCount = 0;
    $visibleLinksCount = 0;

    if ($is_sys_admin) {
        $pendingCount = (int) $pdo->query("SELECT COUNT(*) FROM JOIN_REQUEST WHERE Status = 'Pending'")->fetchColumn();
        $visibleResourcesCount = (int) $pdo->query("SELECT COUNT(*) FROM RESOURCE")->fetchColumn();
        $visibleFilesCount = (int) $pdo->query("SELECT COUNT(*) FROM UPLOADED_FILE")->fetchColumn();
        $visibleLinksCount = (int) $pdo->query("SELECT COUNT(*) FROM EXTERNAL_LINK")->fetchColumn();
    } elseif ($student_id) {
        $pendStmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM JOIN_REQUEST jr
             JOIN STUDY_GROUP sg ON jr.Group_ID = sg.Group_ID
             WHERE jr.Status = 'Pending'
               AND (
                   sg.Created_By = ?
                   OR EXISTS (
                       SELECT 1 FROM GROUP_MEMBER gm
                       WHERE gm.Group_ID = jr.Group_ID
                         AND gm.Student_ID = ?
                         AND gm.Role = 'Admin'
                         AND gm.Status = 'Active'
                   )
               )"
        );
        $pendStmt->execute([$student_id, $student_id]);
        $pendingCount = (int) $pendStmt->fetchColumn();

        $visResCond = "(
            r.Student_ID = ?
            OR EXISTS (
                SELECT 1 FROM STUDY_GROUP_RESOURCE sgr
                JOIN STUDY_GROUP sg ON sgr.Group_ID = sg.Group_ID
                WHERE sgr.Resource_ID = r.Resource_ID
                  AND (
                      sg.Visibility = 'Public'
                      OR sg.Created_By = ?
                      OR EXISTS (
                          SELECT 1 FROM GROUP_MEMBER gm
                          WHERE gm.Group_ID = sg.Group_ID
                            AND gm.Student_ID = ?
                            AND gm.Status = 'Active'
                      )
                  )
            )
        )";

        $resCountStmt = $pdo->prepare("SELECT COUNT(DISTINCT r.Resource_ID) FROM RESOURCE r WHERE $visResCond");
        $resCountStmt->execute([$student_id, $student_id, $student_id]);
        $visibleResourcesCount = (int) $resCountStmt->fetchColumn();

        $fileCountStmt = $pdo->prepare("SELECT COUNT(DISTINCT r.Resource_ID) FROM RESOURCE r JOIN UPLOADED_FILE uf ON r.Resource_ID = uf.Resource_ID WHERE $visResCond");
        $fileCountStmt->execute([$student_id, $student_id, $student_id]);
        $visibleFilesCount = (int) $fileCountStmt->fetchColumn();

        $linkCountStmt = $pdo->prepare("SELECT COUNT(DISTINCT r.Resource_ID) FROM RESOURCE r JOIN EXTERNAL_LINK el ON r.Resource_ID = el.Resource_ID WHERE $visResCond");
        $linkCountStmt->execute([$student_id, $student_id, $student_id]);
        $visibleLinksCount = (int) $linkCountStmt->fetchColumn();
    }

    $counts = [
        'students' => (int) $pdo->query("SELECT COUNT(*) FROM STUDENT")->fetchColumn(),
        'courses' => (int) $pdo->query("SELECT COUNT(*) FROM COURSE")->fetchColumn(),
        'enrollments' => (int) $pdo->query("SELECT COUNT(*) FROM ENROLLMENT")->fetchColumn(),
        'groups' => (int) $pdo->query("SELECT COUNT(*) FROM STUDY_GROUP")->fetchColumn(),
        'active_members' => (int) $pdo->query("SELECT COUNT(*) FROM GROUP_MEMBER WHERE Status = 'Active'")->fetchColumn(),
        'pending_requests' => $pendingCount,
        'resources' => $visibleResourcesCount,
        'uploaded_files' => $visibleFilesCount,
        'external_links' => $visibleLinksCount,
        'sessions' => (int) $pdo->query("SELECT COUNT(*) FROM STUDY_SESSION WHERE Status = 'Scheduled'")->fetchColumn()
    ];

    $my_groups = [];
    if ($is_sys_admin) {
        $my_groups = $pdo->query(
            "SELECT sg.Group_ID, sg.Group_Name, sg.Visibility, c.Course_Code, c.Course_Name,
                    'System Admin' AS Role, 'Active' AS Status
             FROM STUDY_GROUP sg
             JOIN COURSE c ON sg.Course_ID = c.Course_ID
             ORDER BY sg.Created_At DESC"
        )->fetchAll();
    } elseif ($student_id) {
        $stmt = $pdo->prepare(
            "SELECT sg.Group_ID, sg.Group_Name, sg.Visibility, c.Course_Code, c.Course_Name, gm.Role, gm.Status
             FROM GROUP_MEMBER gm
             JOIN STUDY_GROUP sg ON gm.Group_ID = sg.Group_ID
             JOIN COURSE c ON sg.Course_ID = c.Course_ID
             WHERE gm.Student_ID = ?
             ORDER BY gm.Joined_At DESC"
        );
        $stmt->execute([$student_id]);
        $my_groups = $stmt->fetchAll();
    }

    $upcoming_sessions = $pdo->query(
        "SELECT ss.Session_ID, ss.Topic, ss.Date, ss.Start_Time, ss.Duration, ss.Platform, ss.Meeting_Link, ss.Status,
                sg.Group_Name, c.Course_Code, CONCAT(s.FName, ' ', s.LName) AS Scheduled_By
         FROM STUDY_SESSION ss
         JOIN STUDY_GROUP sg ON ss.Group_ID = sg.Group_ID
         JOIN COURSE c ON sg.Course_ID = c.Course_ID
         JOIN STUDENT s ON ss.Student_ID = s.Student_ID
         WHERE ss.Status = 'Scheduled'
         ORDER BY ss.Date ASC, ss.Start_Time ASC
         LIMIT 5"
    )->fetchAll();

    echo json_encode([
        'success' => true,
        'counts' => $counts,
        'my_groups' => $my_groups,
        'upcoming_sessions' => $upcoming_sessions
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
