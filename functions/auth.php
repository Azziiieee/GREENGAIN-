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
