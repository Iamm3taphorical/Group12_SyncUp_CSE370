<?php
// config/auth_helper.php — Shared session and role authorization helpers

function isSystemAdmin(?string $studentId): bool {
    return strcasecmp(trim((string) $studentId), 'admin') === 0;
}

function requireAuthenticatedStudent(): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $studentId = $_SESSION['student_id'] ?? '';
    if (!$studentId) {
        echo json_encode(['success' => false, 'message' => 'Authentication required']);
        exit;
    }
    return (string) $studentId;
}

function isGroupOrSystemAdmin(PDO $pdo, string $studentId, int $groupId): bool {
    if (isSystemAdmin($studentId)) {
        return true;
    }
    if (!$studentId || $groupId <= 0) {
        return false;
    }

    // Group Admin in GROUP_MEMBER
    $stmt = $pdo->prepare(
        "SELECT 1 FROM GROUP_MEMBER
         WHERE Student_ID = ? AND Group_ID = ? AND Role = 'Admin' AND Status = 'Active'
         LIMIT 1"
    );
    $stmt->execute([$studentId, $groupId]);
    if ($stmt->fetchColumn()) {
        return true;
    }

    // Group Creator fallback
    $stmt2 = $pdo->prepare(
        "SELECT 1 FROM STUDY_GROUP WHERE Group_ID = ? AND Created_By = ? LIMIT 1"
    );
    $stmt2->execute([$groupId, $studentId]);
    return (bool) $stmt2->fetchColumn();
}

function canManageResource(PDO $pdo, string $studentId, int $resourceId): bool {
    if (isSystemAdmin($studentId)) {
        return true;
    }
    if (!$studentId || $resourceId <= 0) {
        return false;
    }

    // Uploader check
    $stmt = $pdo->prepare("SELECT 1 FROM RESOURCE WHERE Resource_ID = ? AND Student_ID = ? LIMIT 1");
    $stmt->execute([$resourceId, $studentId]);
    if ($stmt->fetchColumn()) {
        return true;
    }

    // Group owner check (STUDY_GROUP.Created_By for any linked group)
    $stmt2 = $pdo->prepare(
        "SELECT 1
         FROM STUDY_GROUP_RESOURCE sgr
         JOIN STUDY_GROUP sg ON sgr.Group_ID = sg.Group_ID
         WHERE sgr.Resource_ID = ? AND sg.Created_By = ?
         LIMIT 1"
    );
    $stmt2->execute([$resourceId, $studentId]);
    return (bool) $stmt2->fetchColumn();
}
?>
