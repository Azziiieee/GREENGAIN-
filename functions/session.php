<?php
// Tracks login time, 

// Session timeout (1800 = 30 minutes)
define('SESSION_TIMEOUT', 1800);

function startUserSession($pdo)
{
    if (!isset($_SESSION['user_id'])) {
        return false;
    }

    $stmt = $pdo->prepare("
        INSERT INTO user_sessions (user_id, session_start, session_last_activity)
        VALUES (:user_id, NOW(), NOW())
    ");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);

    return $pdo->lastInsertId();
}

function endUserSession($pdo)
{
    if (!isset($_SESSION['session_id'])) {
        return false;
    }

    $stmt = $pdo->prepare("
        UPDATE user_sessions
        SET session_end = NOW(),
            session_duration = TIMESTAMPDIFF(SECOND, session_start, NOW())
        WHERE session_id = :session_id
    ");

    return $stmt->execute(['session_id' => $_SESSION['session_id']]);
}


