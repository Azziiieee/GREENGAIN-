<?php
require_once(__DIR__ . '/../config/config.php');

// 1. Verify the state to prevent CSRF

if (empty($_GET['state']) || empty($_SESSION['oauth_state']) ||
    !hash_equals($_SESSION['oauth_state'], $_GET['state'])) {
    die('Invalid OAuth state.');
}
unset($_SESSION['oauth_state']);

if (empty($_GET['code'])) {
    header('Location: ' . BASE_URL . '/index.php?error=oauth');
    exit;
}

try {
    // 2. Exchange the code for a token

    $client = new Google\Client();
    $client->setClientId(GOOGLE_CLIENT_ID);
    $client->setClientSecret(GOOGLE_CLIENT_SECRET);
    $client->setRedirectUri(GOOGLE_REDIRECT_URI);

    $client->fetchAccessTokenWithAuthCode($_GET['code']);
    $payload = $client->verifyIdToken();

    if (!$payload || empty($payload['email_verified'])) {
        throw new Exception('Unverified Google account');
    }

    // 3. Extract user info

    $googleId = $payload['sub'];
    $email    = $payload['email'];
    $name     = $payload['name'] ?? 'Google User';
    $avatar   = $payload['picture'] ?? null;

    // 4. Find existing user or link local account

    $stmt = $pdo->prepare('SELECT * FROM users WHERE user_google_id = ? LIMIT 1');
    $stmt->execute([$googleId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE user_email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($user = $stmt->fetch(PDO::FETCH_ASSOC)) {
            // Link the Google ID to the existing local account
            $pdo->prepare('UPDATE users SET user_google_id = ?, user_auth_provider = ?, user_avatar_url = ? WHERE user_id = ?')
                ->execute([$googleId, 'google', $avatar, $user['user_id']]);

            $user['user_avatar_url'] = $avatar;
        }
    }

    // 5. Create a new user if they don't exist

    if (!$user) {
        $base = preg_replace('/[^a-z0-9_]/', '', strtolower($name)) ?: 'guser';
        $base = substr($base, 0, 14);
        $username = $base;
        for ($i = 1; ; $i++) {
            $chk = $pdo->prepare('SELECT 1 FROM users WHERE user_username = ? LIMIT 1');
            $chk->execute([$username]);
            if (!$chk->fetchColumn()) break;
            $username = $base . $i;
        }

        // Password is NULL: Google-only accounts cannot use the password login form
        $pdo->prepare(
            'INSERT INTO users (user_email, user_username, user_fullname, user_password, user_google_id, user_auth_provider, user_avatar_url, user_role)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$email, $username, $name, null, $googleId, 'google', $avatar, 'user']);

        $stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
        $stmt->execute([$pdo->lastInsertId()]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$user) {
        throw new Exception('Failed to create user');
    }

    // 6. Check for existing active session (Single Device Login)

    if (hasActiveSession($pdo, $user['user_id'])) {
        logActivity($pdo, $user['user_id'], $user['user_email'], 'login_blocked_active_session', 'failed');
        header('Location: ' . BASE_URL . '/index.php?error=session');
        exit;
    }

    // 7. Log the user in (sets all session variables and creates the DB session record)

    startLoginSession($pdo, $user);

    logActivity($pdo, $_SESSION['user_id'], $_SESSION['user_email'], 'login', 'success');

    // 8. Redirect to the dashboard

    header('Location: ' . BASE_URL . '/app/' . $_SESSION['user_role'] . '/index.php');
    exit;

} catch (Throwable $e) {
    error_log('OAuth error: ' . $e->getMessage());
    header('Location: ' . BASE_URL . '/index.php?error=oauth');
    exit;
}