<?php
// JSON feed for the live leaderboard (used by leaderboard.php and the member dashboard).
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$me = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

// Release the session lock so the 5-second polling doesn't block other pages
session_write_close();

$rows = [];
foreach (getLeaderboard($pdo, 0) as $r) {
    $rows[] = [
        'rank'    => (int) $r['rank'],
        'user_id' => (int) $r['user_id'],
        'name'    => $r['user_fullname'] !== '' ? $r['user_fullname'] : $r['user_username'],
        'user'    => $r['user_username'],
        'plastic' => (float) $r['plastic_kg'],
        'points'  => (int) $r['total_points'],
    ];
}

echo json_encode([
    'rows'    => $rows,
    'me'      => $me,
    'updated' => date('H:i:s'),
]);