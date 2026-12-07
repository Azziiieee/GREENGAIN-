<?php
// Member dashboard: my points, my rank, my history.
require '../../config/config.php';

requireRole('user');

$userId  = (int) $_SESSION['user_id'];
$summary = getUserSummary($pdo, $userId);
$top5    = getLeaderboard($pdo, 5);

$stmt = $pdo->prepare("
    SELECT d.disposal_weight, d.disposal_points, d.disposal_status, d.disposal_created_at, c.category_name
    FROM disposals d
    INNER JOIN waste_categories c ON c.category_id = d.category_id
    WHERE d.user_id = ?
    ORDER BY d.disposal_id DESC
    LIMIT 50
");
$stmt->execute([$userId]);
$history = $stmt->fetchAll();

$pageTitle = 'My Points';
$activeNav = 'user';
require '../../includes/header.php';
?>
<h2 class="mb-1">Hello, <?= e($_SESSION['user_fullname']) ?>!</h2>
<p class="text-muted">Every kilogram you recycle earns points. Keep going!</p>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="card stat-card p-3"><div class="stat-label">Total Points</div><div class="stat-value"><?= number_format($summary['total_points'] ?? 0) ?></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card p-3"><div class="stat-label">Rank</div><div class="stat-value">#<?= (int) ($summary['rank'] ?? 0) ?> <small class="fs-6 text-muted">of <?= (int) ($summary['total_users'] ?? 0) ?></small></div></div></div>
    <div class="col-12 col-md-6"><div class="card stat-card p-3"><div class="stat-label">Plastic Recycled</div><div class="stat-value"><?= number_format($summary['plastic_kg'] ?? 0, 2) ?> kg</div></div></div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-white fw-bold">My Disposal History</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Date</th><th>Type</th><th class="text-end">Kg</th><th class="text-end">Points</th></tr></thead>
                    <tbody>
                    <?php foreach ($history as $h): $void = $h['disposal_status'] === 'voided'; ?>
                        <tr class="<?= $void ? 'text-muted text-decoration-line-through' : '' ?>">
                            <td><?= e($h['disposal_created_at']) ?><?= $void ? ' <small>(voided)</small>' : '' ?></td>
                            <td><span class="badge badge-<?= e(strtolower($h['category_name'])) ?>"><?= e($h['category_name']) ?></span></td>
                            <td class="text-end"><?= number_format($h['disposal_weight'], 2) ?></td>
                            <td class="text-end"><?= $void ? 0 : '+' . (int) $h['disposal_points'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$history): ?><tr><td colspan="4" class="text-center text-muted py-4">No disposals yet. Bring your plastic waste to a collection point!</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header bg-white fw-bold d-flex justify-content-between">
                <span>Top 5 <span class="live-dot ms-1"></span></span>
                <a href="<?= BASE_URL ?>/leaderboard.php" class="small">Full board</a>
            </div>
            <ul class="list-group list-group-flush" id="top5">
                <?php foreach ($top5 as $r): ?>
                    <li class="list-group-item d-flex justify-content-between <?= (int) $r['user_id'] === $userId ? 'me' : '' ?>">
                        <span>#<?= (int) $r['rank'] ?> <?= e($r['user_fullname']) ?></span>
                        <strong><?= number_format($r['total_points']) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>
<script>
// Refresh the Top 5 every 5 seconds
async function refreshTop5() {
    try {
        const data = await (await fetch('<?= BASE_URL ?>/api/leaderboard.php', {cache: 'no-store'})).json();
        const ul = document.getElementById('top5');
        ul.replaceChildren();
        data.rows.slice(0, 5).forEach(r => {
            const li = document.createElement('li');
            li.className = 'list-group-item d-flex justify-content-between' + (r.user_id === data.me ? ' me' : '');
            const a = document.createElement('span'); a.textContent = '#' + r.rank + ' ' + r.name;
            const b = document.createElement('strong'); b.textContent = r.points.toLocaleString();
            li.append(a, b); ul.appendChild(li);
        });
    } catch (e) {}
}
setInterval(refreshTop5, 5000);
</script>
<?php require '../../includes/footer.php'; ?>
