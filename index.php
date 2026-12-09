<?php

require_once 'config/config.php';

if (isset($_SESSION['user_id'])) {
    redirect('/app/' . $_SESSION['user_role'] . '/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();

    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {
        logActivity($pdo, null, $login, 'login', 'failed');
        $error = 'Please enter your username/email and password.';
    } else {
        $result = loginUser($pdo, $login, $password);

        if ($result === true) {
            logActivity($pdo, $_SESSION['user_id'], $_SESSION['user_email'], 'login', 'success');
            redirect('/app/' . $_SESSION['user_role'] . '/index.php');
        } elseif ($result === 'active_session') {
            $error = 'This account is already signed in on another device.';
            logActivity($pdo, null, $login, 'login_blocked_active_session', 'failed');
        } else {
            $error = 'Invalid login credentials.';
            logActivity($pdo, null, $login, 'login', 'failed');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=2.0">
    <title>Sign In | GreenGain</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/style.css">
    <div class="d-flex justify-content-center align-items-center min-vh-100">
</head>
<body>
<div class="login-wrap">
    <div class="card login-card p-5">
        <div class="text-center mb-4">
            <h3 class="mb-0 text-success fw-bold">GreenGain</h3>
            <small class="text-muted">Plastic Management Reward System</small>
        </div>

        <?php if (isset($_GET['timeout'])): ?>
            <div class="alert alert-warning">Your session timed out. Please sign in again.</div>
        <?php endif; ?>
        <?php 

        
        $oauthErrors = [
            'oauth'   => 'Google sign-in failed. Please try again.',
            'session' => 'This account is already signed in on another device.',
            'config'  => 'Google sign-in is not set up yet. Check the .env file and run composer install.',
        ];
        if (isset($oauthErrors[$_GET['error'] ?? ''])): ?>
            <div class="alert alert-danger"><?= e($oauthErrors[$_GET['error']]) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <?= csrfField() ?>

            <label class="form-label">Username or Email</label>
            <input type="text" name="login" class="form-control mb-3" value="<?= e($_POST['login'] ?? '') ?>" required autofocus>
    
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control mb-3" required>

            <button type="submit" class="btn btn-gg w-500">Sign In</button>
   
</form>
   
</body>
</html>
