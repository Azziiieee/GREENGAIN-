<?php


define('MAX_WEIGHT_PER_RECORD', 100); // kg

function getCategories($pdo)
{
    return $pdo->query("SELECT * FROM waste_categories ORDER BY category_id")->fetchAll();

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

