<?php
// Waste disposal logic

define('MAX_WEIGHT_PER_RECORD', 100); // kg

function getCategories($pdo)
{
    return $pdo->query("SELECT * FROM waste_categories ORDER BY category_id")->fetchAll();
}

function recordDisposal($pdo, $userId, $categoryId, $weight, $recordedBy)
{
    if ($userId <= 0 || $categoryId <= 0) {
        return [false, 'Please choose a user and a waste type.'];
    }
    if ($weight <= 0 || $weight > MAX_WEIGHT_PER_RECORD) {
        return [false, 'Weight must be more than 0 and not more than ' . MAX_WEIGHT_PER_RECORD . ' kg.'];
    }

    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ? AND user_role = 'user'");
    $stmt->execute([$userId]);
    if (!$stmt->fetch()) {
        return [false, 'User not found.'];
    }

    $stmt = $pdo->prepare("SELECT category_name, category_points_per_kg FROM waste_categories WHERE category_id = ?");
    $stmt->execute([$categoryId]);
    $category = $stmt->fetch();
    if (!$category) {
        return [false, 'Waste type not found.'];
    }

    $points = (int) round($weight * $category['category_points_per_kg']);

    $stmt = $pdo->prepare("
        INSERT INTO disposals (user_id, category_id, disposal_weight, disposal_points, recorded_by)
        VALUES (?,?,?,?,?)
    ");
    $stmt->execute([$userId, $categoryId, $weight, $points, $recordedBy]);

    return [true, "Recorded {$weight} kg of {$category['category_name']} (+{$points} points)."];
}

function voidDisposal($pdo, $disposalId)
{
    $stmt = $pdo->prepare("
        UPDATE disposals SET disposal_status = 'voided'
        WHERE disposal_id = ? AND disposal_status = 'valid'
    ");
    $stmt->execute([$disposalId]);
    return $stmt->rowCount() > 0;
}

// Live leaderboard: users ranked by total points (only valid records count).
// $limit = 0 means show everyone.
function getLeaderboard($pdo, $limit = 10)
{
    $limit = max(0, (int) $limit);

    $rows = $pdo->query("
        SELECT
            u.user_id,
            u.user_username,
            u.user_fullname,
            COALESCE(SUM(d.disposal_points), 0) AS total_points,
            COALESCE(SUM(d.disposal_weight), 0) AS plastic_kg
        FROM users u
        LEFT JOIN disposals d ON d.user_id = u.user_id AND d.disposal_status = 'valid'
        WHERE u.user_role = 'user'
        GROUP BY u.user_id, u.user_username, u.user_fullname
        ORDER BY total_points DESC, u.user_username ASC
    ")->fetchAll();

    // Rank numbers (same points = same rank)
    $rank = 0;
    $prev = null;
    foreach ($rows as $i => &$row) {
        if ($row['total_points'] !== $prev) {
            $rank = $i + 1;
            $prev = $row['total_points'];
        }
        $row['rank'] = $rank;
    }
    unset($row);

    return $limit > 0 ? array_slice($rows, 0, $limit) : $rows;
}

function getUserSummary($pdo, $userId)
{
    $board = getLeaderboard($pdo, 0);
    foreach ($board as $row) {
        if ((int) $row['user_id'] === (int) $userId) {
            $row['total_users'] = count($board);
            return $row;
        }
    }
    return null;
}