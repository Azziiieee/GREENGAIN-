<?php




require_once __DIR__ . '/../functions/redirect.php';
require_once __DIR__ . '/../functions/sessions.php';
require_once __DIR__ . '/../functions/disposals.php';


define('BASE_URL', getenv('GG_BASE_URL') ?: 'http://localhost/it64');

define('DB_HOST', getenv('GG_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('GG_DB_NAME') ?: 'IT64');
define('DB_USER', getenv('GG_DB_USER') ?: 'root');
define('DB_PASS', getenv('GG_DB_PASS') ?: '');


try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die("Connection Failed: " . $e->getMessage());
}
