<?php
// ============================================================
// Dial System — api/get_entries.php
// GET params:
//   ?mode=last        → returns the single most recent entry (for card corners)
//   ?mode=today       → all entries for today
//   ?mode=recent&days=30  → daily averages for past N days
// ============================================================

require_once __DIR__ . '/../config.php';
require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

$mode = $_GET['mode'] ?? 'last';
$db   = get_db();
$uid  = $_SESSION['user_id'];

try {
    switch ($mode) {

        // Most recent single entry — used to populate card corners on load
        case 'last':
            $stmt = $db->prepare(
                'SELECT id, logged_at, pressure, friction, energy, note
                 FROM entries
                 WHERE user_id = ?
                 ORDER BY logged_at DESC
                 LIMIT 1'
            );
            $stmt->execute([$uid]);
            $row = $stmt->fetch();
            json_response($row ?: null);

        // All entries for today — used in the Today timeline view
        case 'today':
            $today = date('Y-m-d');
            $stmt  = $db->prepare(
                'SELECT id, logged_at, pressure, friction, energy, note
                 FROM entries
                 WHERE user_id = ?
                   AND DATE(logged_at) = ?
                 ORDER BY logged_at ASC'
            );
            $stmt->execute([$uid, $today]);
            json_response($stmt->fetchAll());

        // Daily averages over past N days — used for trend charts
        case 'recent':
            $days = max(1, min(365, (int)($_GET['days'] ?? 30)));
            $stmt = $db->prepare(
                'SELECT
                   DATE(logged_at)          AS day,
                   ROUND(AVG(pressure), 2)  AS avg_pressure,
                   ROUND(AVG(friction),  2) AS avg_friction,
                   ROUND(AVG(energy),    2) AS avg_energy,
                   COUNT(*)                 AS entry_count
                 FROM entries
                 WHERE user_id = ?
                   AND logged_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
                 GROUP BY DATE(logged_at)
                 ORDER BY day ASC'
            );
            $stmt->execute([$uid, $days]);
            json_response($stmt->fetchAll());

        default:
            json_response(['error' => 'Unknown mode'], 400);
    }
} catch (PDOException $e) {
    json_response(['error' => 'Database error'], 500);
}
