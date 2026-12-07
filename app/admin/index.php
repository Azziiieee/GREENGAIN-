<?php
// Admin panel: users, point rates, activity logs, user sessions.
// Logs and sessions come from IT34B; users CRUD comes from the IT30B students CRUD.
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
    }

    // Update user
    if ($section === 'users' && $action === 'update') {
        $id   = (int) ($_GET['id'] ?? 0);
        $full = trim($_POST['fullname'] ?? '');
        $mail = trim($_POST['email'] ?? '');
        $pass = $_POST['password'] ?? '';
        $role = in_array($_POST['role'] ?? '', $roles, true) ? $_POST['role'] : 'user';

        if ($id === (int) $me) { $role = 'admin'; } // an admin cannot remove their own admin role

        if ($full === '' || !filter_var($mail, FILTER_VALIDATE_EMAIL) || ($pass !== '' && strlen($pass) < 8)) {
            flash('Check the form: name, valid email, and password 8+ characters (or leave it empty).', 'danger');
            redirect('/app/admin/index.php?section=users&action=update&id=' . $id);
        }
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_email = ? AND user_id <> ?");
        $stmt->execute([$mail, $id]);
        if ($stmt->fetch()) {
            flash('That email is already used.', 'danger');
            redirect('/app/admin/index.php?section=users&action=update&id=' . $id);
        }
        if ($pass !== '') {
            $stmt = $pdo->prepare("UPDATE users SET user_fullname=?, user_email=?, user_role=?, user_password=? WHERE user_id=?");
            $stmt->execute([$full, $mail, $role, password_hash($pass, PASSWORD_DEFAULT), $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET user_fullname=?, user_email=?, user_role=? WHERE user_id=?");
            $stmt->execute([$full, $mail, $role, $id]);
        }
        logActivity($pdo, $me, $_SESSION['user_email'], 'update_user_' . $id, 'success');
        flash('User updated.');
        redirect('/app/admin/index.php?section=users');
    }

    // Delete user
    if ($section === 'users' && $action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) $me) {
            flash('You cannot delete your own account.', 'danger');
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt->execute([$id]);
            logActivity($pdo, $me, $_SESSION['user_email'], 'delete_user_' . $id, 'success');
            flash('User deleted.');
        }
        redirect('/app/admin/index.php?section=users');
    }

    // Update point rates
    if ($section === 'rates') {
        $stmt = $pdo->prepare("UPDATE waste_categories SET category_points_per_kg = ? WHERE category_id = ?");
        foreach (($_POST['rate'] ?? []) as $catId => $rate) {
            $rate = (int) $rate;
            if ($rate >= 0 && $rate <= 1000) {
                $stmt->execute([$rate, (int) $catId]);
            }
        }
        logActivity($pdo, $me, $_SESSION['user_email'], 'update_point_rates', 'success');
        flash('Point rates saved. New records will use these rates.');
        redirect('/app/admin/index.php?section=rates');
    }
}

// ---------- Data for each section ----------
$editUser = null;
if ($section === 'overview') {
    $stats = [
        'Members'         => $pdo->query("SELECT COUNT(*) FROM users WHERE user_role='user'")->fetchColumn(),
        'Disposals'       => $pdo->query("SELECT COUNT(*) FROM disposals WHERE disposal_status='valid'")->fetchColumn(),
        'Total kg'        => number_format((float) $pdo->query("SELECT COALESCE(SUM(disposal_weight),0) FROM disposals WHERE disposal_status='valid'")->fetchColumn(), 2),
        'Points awarded'  => number_format((int) $pdo->query("SELECT COALESCE(SUM(disposal_points),0) FROM disposals WHERE disposal_status='valid'")->fetchColumn()),
    ];
    $perType = $pdo->query("
        SELECT c.category_name, COALESCE(SUM(d.disposal_weight),0) AS kg, COALESCE(SUM(d.disposal_points),0) AS pts
        FROM waste_categories c
        LEFT JOIN disposals d ON d.category_id = c.category_id AND d.disposal_status='valid'
        GROUP BY c.category_id, c.category_name ORDER BY c.category_id
    ")->fetchAll();
} elseif ($section === 'users') {
    if ($action === 'update') {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->execute([(int) ($_GET['id'] ?? 0)]);
        $editUser = $stmt->fetch();
        if (!$editUser) { flash('User not found.', 'danger'); redirect('/app/admin/index.php?section=users'); }
    }
    $users = $pdo->query("SELECT * FROM users ORDER BY user_id DESC")->fetchAll();
} elseif ($section === 'rates') {
    $categories = getCategories($pdo);
} elseif ($section === 'activity-logs') {
    $activities = $pdo->query("SELECT * FROM activity_logs ORDER BY activity_log_id DESC LIMIT 500")->fetchAll();
} elseif ($section === 'user-sessions') {
    $sessions = $pdo->query("
        SELECT us.*, u.user_username, u.user_email, u.user_role
        FROM user_sessions us INNER JOIN users u ON u.user_id = us.user_id
        ORDER BY us.session_start DESC LIMIT 500
    ")->fetchAll();
}

$pageTitle = 'Admin';
$activeNav = 'admin';
require '../../includes/header.php';

$tabs = ['overview' => 'Overview', 'users' => 'Users', 'rates' => 'Point Rates', 'activity-logs' => 'Activity Logs', 'user-sessions' => 'User Sessions'];
?>
<h2 class="mb-3">Admin Panel</h2>
<ul class="nav nav-pills mb-4">
    <?php foreach ($tabs as $key => $label): ?>
        <li class="nav-item"><a class="nav-link <?= $section === $key ? 'active bg-success' : 'text-success' ?>" href="?section=<?= $key ?>"><?= $label ?></a></li>
    <?php endforeach; ?>
</ul>

<?php if ($section === 'overview'): ?>
    <div class="row g-3 mb-4">
        <?php foreach ($stats as $label => $value): ?>
            <div class="col-6 col-md-3"><div class="card stat-card p-3"><div class="stat-label"><?= e($label) ?></div><div class="stat-value"><?= e($value) ?></div></div></div>
        <?php endforeach; ?>
    </div>
    <div class="card"><div class="card-header bg-white fw-bold">Waste collected by type</div>
        <table class="table mb-0"><thead class="table-light"><tr><th>Type</th><th class="text-end">Kg</th><th class="text-end">Points</th></tr></thead><tbody>
        <?php foreach ($perType as $t): ?>
            <tr><td><span class="badge badge-<?= e(strtolower($t['category_name'])) ?>"><?= e($t['category_name']) ?></span></td><td class="text-end"><?= number_format($t['kg'], 2) ?></td><td class="text-end"><?= number_format($t['pts']) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
    </div>

<?php elseif ($section === 'users' && ($action === 'create' || $action === 'update')): ?>
    <div class="card p-4" style="max-width:520px">
        <h5><?= $action === 'create' ? 'Create User' : 'Update User' ?></h5>
        <form method="POST">
            <?= csrfField() ?>
            <label class="form-label">Full Name</label>
            <input type="text" name="fullname" class="form-control mb-2" value="<?= e($editUser['user_fullname'] ?? '') ?>" required>
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control mb-2" value="<?= e($editUser['user_username'] ?? '') ?>" <?= $action === 'update' ? 'disabled' : 'required' ?>>
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control mb-2" value="<?= e($editUser['user_email'] ?? '') ?>" required>
            <label class="form-label">Role</label>
            <select name="role" class="form-select mb-2">
                <?php foreach ($roles as $r): ?>
                    <option value="<?= $r ?>" <?= ($editUser['user_role'] ?? 'user') === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                <?php endforeach; ?>
            </select>
            <label class="form-label">Password <?= $action === 'update' ? '<small class="text-muted">(leave empty to keep)</small>' : '' ?></label>
            <input type="password" name="password" class="form-control mb-3" <?= $action === 'create' ? 'required' : '' ?>>
            <button class="btn btn-gg"><?= $action === 'create' ? 'Save' : 'Update' ?></button>
            <a href="?section=users" class="btn btn-link">Cancel</a>
        </form>
    </div>

<?php elseif ($section === 'users'): ?>
    <p><a class="btn btn-gg btn-sm" href="?section=users&action=create">Add user</a></p>
    <div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>ID</th><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Login</th><th>Created</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= (int) $u['user_id'] ?></td><td><?= e($u['user_fullname']) ?></td><td><?= e($u['user_username']) ?></td>
                <td><?= e($u['user_email']) ?></td><td><?= e($u['user_role']) ?></td><td><?= e($u['user_auth_provider']) ?></td><td><?= e($u['user_created_at']) ?></td>
                <td class="d-flex gap-2">
                    <a class="btn btn-sm btn-outline-success" href="?section=users&action=update&id=<?= (int) $u['user_id'] ?>">Edit</a>
                    <?php if ((int) $u['user_id'] !== (int) $_SESSION['user_id']): ?>
                        <form method="POST" action="?section=users&action=delete" onsubmit="return confirm('Delete this user and all their records?');">
                            <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $u['user_id'] ?>">
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div></div>

<?php elseif ($section === 'rates'): ?>
    <div class="card p-4" style="max-width:480px">
        <h5>Points per kilogram</h5>
        <form method="POST">
            <?= csrfField() ?>
            <?php foreach ($categories as $c): ?>
                <label class="form-label"><?= e($c['category_name']) ?></label>
                <input type="number" name="rate[<?= (int) $c['category_id'] ?>]" class="form-control mb-3" min="0" max="1000" value="<?= (int) $c['category_points_per_kg'] ?>" required>
            <?php endforeach; ?>
            <button class="btn btn-gg">Save Rates</button>
        </form>
    </div>

<?php elseif ($section === 'activity-logs'): ?>
    <div class="card"><div class="table-responsive"><table class="table table-sm table-hover mb-0">
        <thead class="table-light"><tr><th>ID</th><th>User ID</th><th>Email</th><th>Action</th><th>Status</th><th>IP</th><th>User Agent</th><th>Date &amp; Time</th></tr></thead><tbody>
        <?php foreach ($activities as $a): ?>
            <tr>
                <td><?= (int) $a['activity_log_id'] ?></td><td><?= e($a['user_id']) ?></td><td><?= e($a['user_email']) ?></td>
                <td><?= e($a['activity_log_action']) ?></td>
                <td><span class="badge <?= $a['activity_log_status'] === 'success' ? 'bg-success' : 'bg-danger' ?>"><?= e($a['activity_log_status']) ?></span></td>
                <td><?= e($a['activity_log_ip_address']) ?></td><td class="small"><?= e($a['activity_log_user_agent']) ?></td><td><?= e($a['activity_log_created_at']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div></div>

<?php elseif ($section === 'user-sessions'): ?>
    <div class="card"><div class="table-responsive"><table class="table table-sm table-hover mb-0">
        <thead class="table-light"><tr><th>Session</th><th>User</th><th>Role</th><th>Start</th><th>End</th><th>Duration</th></tr></thead><tbody>
        <?php foreach ($sessions as $s): ?>
            <tr>
                <td><?= (int) $s['session_id'] ?></td><td><?= e($s['user_username']) ?> <small class="text-muted"><?= e($s['user_email']) ?></small></td>
                <td><?= e($s['user_role']) ?></td><td><?= e($s['session_start']) ?></td>
                <td><?= $s['session_end'] ? e($s['session_end']) : 'Active' ?></td>
                <td><?php if ($s['session_duration'] !== null) { $t = (int) $s['session_duration']; printf('%02d hr %02d min %02d sec', intdiv($t, 3600), intdiv($t % 3600, 60), $t % 60); } else { echo 'Active'; } ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div></div>
<?php endif; ?>
<?php require '../../includes/footer.php'; ?>
