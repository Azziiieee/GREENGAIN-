<?php

require '../../config/config.php';

requireRole('admin');

$section = $_GET['section'] ?? 'overview';
$action  = $_GET['action'] ?? '';
$roles   = ['admin', 'manager', 'user'];

// ---------- POST actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $me = $_SESSION['user_id'];

    // Create user
    if ($section === 'users' && $action === 'create') {
        $full = trim($_POST['fullname'] ?? '');
        $name = trim($_POST['username'] ?? '');
        $mail = trim($_POST['email'] ?? '');
        $pass = $_POST['password'] ?? '';
        $role = in_array($_POST['role'] ?? '', $roles, true) ? $_POST['role'] : 'user';

        if ($full === '' || !preg_match('/^[A-Za-z0-9_]{3,20}$/', $name) || !filter_var($mail, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
            flash('Check the form: name, username (3-20 letters/numbers), valid email, password 8+ characters.', 'danger');
            redirect('/app/admin/index.php?section=users&action=create');
        }
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_email = ? OR user_username = ?");
        $stmt->execute([$mail, $name]);
        if ($stmt->fetch()) {
            flash('That username or email is already used.', 'danger');
            redirect('/app/admin/index.php?section=users&action=create');
        }
        $stmt = $pdo->prepare("INSERT INTO users (user_email, user_username, user_fullname, user_password, user_role) VALUES (?,?,?,?,?)");
        $stmt->execute([$mail, $name, $full, password_hash($pass, PASSWORD_DEFAULT), $role]);
        logActivity($pdo, $me, $_SESSION['user_email'], 'create_user_' . $name, 'success');
        flash('User created.');
        redirect('/app/admin/index.php?section=users');
   