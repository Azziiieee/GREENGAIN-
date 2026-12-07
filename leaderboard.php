<?php
// Live leaderboard. The table refreshes itself every 5 seconds.
require_once 'config/config.php';

$pageTitle = 'Leaderboard';
$activeNav = 'leaderboard';
require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h2 class="mb-0">&#127942; Leaderboard</h2>
        <small class="text-muted">Ranked by total points from plastic disposal.</small>
    </div>
    <div class="text-end small text-muted">
        <span class="live-dot"></span> Live &middot; updated <span id="updated">--:--:--</span>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Rank</th><th>Member</th>
                    <th class="text-end">Plastic (kg)</th>
                    <th class="text-end">Points</th>
                </tr>
            </thead>
            <tbody id="board"><tr><td colspan="4" class="text-center text-muted py-4">Loading...</td></tr></tbody>
        </table>
    </div>
</div>

<script>
const API = '<?= BASE_URL ?>/api/leaderboard.php';
const medals = {1: '\u{1F947}', 2: '\u{1F948}', 3: '\u{1F949}'};

function cell(text, cls) {
    const td = document.createElement('td');
    td.textContent = text;
    if (cls) td.className = cls;
    return td;
}

async function loadBoard() {
    try {
        const res = await fetch(API, {cache: 'no-store'});
        const data = await res.json();
        const body = document.getElementById('board');
        body.replaceChildren();

        if (!data.rows.length) {
            body.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4">No members yet.</td></tr>';
        }
        data.rows.forEach(r => {
            const tr = document.createElement('tr');
            if (r.rank <= 3) tr.className = 'rank-' + r.rank;
            if (r.user_id === data.me) tr.classList.add('me');
            tr.appendChild(cell((medals[r.rank] || '') + ' ' + r.rank));
            tr.appendChild(cell(r.name + ' (@' + r.user + ')'));
            tr.appendChild(cell(r.plastic.toFixed(2), 'text-end'));
            tr.appendChild(cell(r.points.toLocaleString(), 'text-end fw-bold'));
            body.appendChild(tr);
        });
        document.getElementById('updated').textContent = data.updated;
    } catch (err) {
        document.getElementById('updated').textContent = 'connection problem';
    }
}
loadBoard();
setInterval(loadBoard, 5000);
</script>
<?php require 'includes/footer.php'; ?>
