<?php


function loginUser($pdo, $login, $password)
{
    $stmt = $pdo->prepare("
        SELECT user_id, user_email, user_username, user_fullname, user_password, user_role, user_avatar_url
        FROM users
        WHERE user_email = :email OR user_username = :username
        LIMIT 1
    ");
    $stmt->execute([':email' => $login, ':username' => $login]);
    $user = $stmt->fetch();

    if (!$user || empty($user['user_password']) || !password_verify($password, $user['user_password'])) {
        return false;
    }

    if (hasActiveSession($pdo, $user['user_id'])) {
        return 'active_session';
    }

    startLoginSession($pdo, $user);

    return true;
}

function startLoginSession($pdo, $user)
{
    session_regenerate_id(true);

    $_SESSION['user_id']       = (int) $user['user_id'];
    $_SESSION['user_email']    = $user['user_email'];
    $_SESSION['user_username'] = $user['user_username'];
    $_SESSION['user_fullname'] = $user['user_fullname'];
    $_SESSION['user_role']     = $user['user_role'];
    $_SESSION['user_avatar']   = $user['user_avatar_url'] ?? null;
    $_SESSION['session_id']    = startUserSession($pdo);
    $_SESSION['last_activity'] = time();
}

function requireLogin()
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
    checkSessionTimeout();
}

// RBAC: Role-Based Access Control

function requireRole($roles)
{
    requireLogin();

    if (!in_array($_SESSION['user_role'], (array) $roles, true)) {
        http_response_code(403);
        die('Access denied.');
    }
}

function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}
