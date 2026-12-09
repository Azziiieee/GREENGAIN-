<?php
// Manager: record plastic disposals and void wrong records.
require '../../config/config.php';

requireRole('manager');

$section = $_GET['section'] ?? 'record';
$action  = $_GET['action'] ?? '';

// RECORD a disposal
if ($section === 'record' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();

    $userId     = (int) ($_POST['user_id'] ?? 0);
    $categoryId = (int) getCategories($pdo)[0]['category_id']; // Plastic is the only waste type
    $weight     = round((float) ($_POST['weight'] ?? 0), 2);

    [$ok, $message] = recordDisposal($pdo, $userId, $categoryId, $weight, $_SESSION['user_id']);

    logActivity($pdo, $_SESSION['user_id'], $_SESSION['user_email'], 'record_disposal', $ok ? 'success' : 'failed');
    flash($message, $ok ? 'success' : 'danger');
    redirect('/app/manager/index.php?section=record');
}

// VOID a disposal (POST only, so a link click cannot change data)
if ($section === 'history' && $action === 'void' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();

    $id = (int) ($_POST['id'] ?? 0);
    $ok = voidDisposal($pdo, $id);

    logActivity($pdo, $_SESSION['user_id'], $_SESSION['user_email'], 'void_disposal_' . $id, $ok ? 'success' : 'failed');
    flash($ok ? 'Record voided. Points were removed.' : 'Record not found or already voided.', $ok ? 'success' : 'warning');
    redirect('/app/manager/index.php?section=history');
}

$users = $pdo->query("
    SELECT user_id, user_fullname, user_username
    FROM users WHERE user_role = 'user'
    ORDER BY user_fullname
")->fetchAll();
$categories = getCategories($pdo);

$history = [];
if ($section === 'history') {
    $history = $pdo->query("
        SELECT d.*, u.user_fullname, u.user_username, c.category_name, r.user_username AS recorder
        FROM disposals d
        INNER JOIN users u ON u.user_id = d.user_id
        INNER JOIN waste_categories c ON c.category_id = d.category_id
        LEFT JOIN users r ON r.user_id = d.recorded_by
        ORDER BY d.disposal_id DESC
        LIMIT 200
    ")->fetchAll();
}

$pageTitle = 'Record Waste';
$activeNav = 'manager';
require '../../includes/header.php';
?>
<h2 class="mb-3">Waste Collection</h2>
<ul class="nav nav-pills mb-4">
    <li class="nav-item"><a class="nav-link <?= $section === 'record' ? 'active bg-success' : 'text-success' ?>" href="?section=record">Record Disposal</a></li>
    <li class="nav-item"><a class="nav-link <?= $section === 'history' ? 'active bg-success' : 'text-success' ?>" href="?section=history">History</a></li>
</ul>

<?php if ($section === 'record'): ?>
<div class="row">
    <div class="col-lg-6">
        <div class="card p-4">
            <h5>New Disposal</h5>
            <?php if (!$users): ?>
                <p class="text-muted mb-0">There are no members yet. Members appear here after they sign in with Google for the first time.</p>
            <?php else: ?>
            <form method="POST">
                <?= csrfField() ?>
                <label class="form-label">Member</label>
                <select name="user_id" class="form-select mb-3" required>
                    <option value="">-- Select Member --</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= (int) $u['user_id'] ?>"><?= e($u['user_fullname'] . ' (@' . $u['user_username'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>

                <label class="form-label">Plastic Weight (kg)</label>
                <input type="number" name="weight" id="weight" class="form-control mb-2" step="0.01" min="0.01" max="<?= MAX_WEIGHT_PER_RECORD ?>" required>
                <div class="mb-3 text-success fw-semibold">Points to award: <span id="preview">0</span></div>

                <button type="submit" class="btn btn-gg">Save Disposal</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-6 mt-4 mt-lg-0">
        <div class="card p-4">
            <h5>Point Rates</h5>
            <ul class="list-group list-group-flush">
                <?php foreach ($categories as $c): ?>
                    <li class="list-group-item d-flex justify-content-between">
                        <span><?= e($c['category_name']) ?></span>
                        <strong><?= (int) $c['category_points_per_kg'] ?> points per kg</strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>
<script>
const w = document.getElementById('weight');
const rate = <?= (int) $categories[0]['category_points_per_kg'] ?>;
if (w) w.addEventListener('input', () => {
    document.getElementById('preview').textContent = Math.round((Number(w.value) || 0) * rate);
});
</script>

<?php else: ?>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>ID</th><th>Member</th><th>Type</th><th class="text-end">Kg</th><th class="text-end">Points</th><th>Recorded By</th><th>Date</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($history as $h): ?>
                <tr class="<?= $h['disposal_status'] === 'voided' ? 'text-muted text-decoration-line-through' : '' ?>">
                    <td><?= (int) $h['disposal_id'] ?></td>
                    <td><?= e($h['user_fullname']) ?> <small>(@<?= e($h['user_username']) ?>)</small></td>
                    <td><span class="badge badge-<?= e(strtolower($h['category_name'])) ?>"><?= e($h['category_name']) ?></span></td>
                    <td class="text-end"><?= number_format($h['disposal_weight'], 2) ?></td>
                    <td class="text-end"><?= (int) $h['disposal_points'] ?></td>
                    <td><?= e($h['recorder'] ?? '-') ?></td>
                    <td><?= e($h['disposal_created_at']) ?></td>
                    <td><?= e($h['disposal_status']) ?></td>
                    <td>
                        <?php if ($h['disposal_status'] === 'valid'): ?>
                            <form method="POST" action="?section=history&action=void" onsubmit="return confirm('Void this record? Points will be removed.');">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= (int) $h['disposal_id'] ?>">
                                <button class="btn btn-sm btn-outline-danger">Void</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$history): ?><tr><td colspan="9" class="text-center text-muted py-4">No records yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php require '../../includes/footer.php'; ?>