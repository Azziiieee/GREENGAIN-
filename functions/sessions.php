<?php
// Database sessions  Tracks login time, logout time and duration.

//  (1800 = 30 minutes)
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


function hasActiveSession($pdo, $user_id)
{
    $stmt = $pdo->prepare("
        SELECT session_id
        FROM user_sessions
        WHERE user_id = :user_id
          AND session_end IS NULL
          AND session_last_activity > (NOW() - INTERVAL " . SESSION_TIMEOUT . " SECOND)
        LIMIT 1
    ");
    $stmt->execute(['user_id' => $user_id]);

    return (bool) $stmt->fetchColumn();
}

function checkSessionTimeout()
{
    global $pdo;

    if (isset($_SESSION['last_activity'])) {
        $inactive_time = time() - $_SESSION['last_activity'];

        if ($inactive_time > SESSION_TIMEOUT) {
            logActivity($pdo, $_SESSION['user_id'], $_SESSION['user_email'] ?? null, 'logout_session_timeout', 'success');
            endUserSession($pdo);

            session_unset();
            session_destroy();

            header('Location: ' . BASE_URL . '/index.php?timeout=1');
            exit;
        }
    }

    $_SESSION['last_activity'] = time();

    // Keep the database session fresh
    if (isset($_SESSION['session_id'])) {
        $stmt = $pdo->prepare("UPDATE user_sessions SET session_last_activity = NOW() WHERE session_id = ?");
        $stmt->execute([$_SESSION['session_id']]);
    }
}
