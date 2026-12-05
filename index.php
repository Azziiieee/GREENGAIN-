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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In  GreenGain</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="login-wrap">
    <div class="card login-card p-4">
        <div class="text-center mb-3">
            <div style="font-size:2.5rem">&#9851;</div>
            <h3 class="mb-0 text-success fw-bold">GreenGain</h3>
            <small class="text-muted">Trash Management Reward System</small>
        </div>