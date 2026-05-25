<?php
// ============================================================
// Dial System — api/get_weekly.php
// Returns this week vs last week averages per dimension.
// Week is Mon–Sun. Returns:
//   { this_week: {pressure, friction, energy, count},
//     last_week: {pressure, friction, energy, count} }
// ============================================================

require_once __DIR__ . '/../config.php';
require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

$db  = get_db();
$uid = $_SESSION['user_id'];

try {
    // Calculate Monday of current week and last week
    $now          = new DateTimeImmutable('now', new DateTimeZone(APP_TIMEZONE));
    $dayOfWeek    = (int) $now->format('N'); // 1=Mon … 7=Sun
    $thisMonday   = $now->modify('-' . ($dayOfWeek - 1) . ' days')->format('Y-m-d');
    $lastMonday   = $now->modify('-' . ($dayOfWeek + 6) . ' days')->format('Y-m-d');
    $lastSunday   = $now->modify('-' . ($dayOfWeek) . ' days')->format('Y-m-d');

    $stmt = $db->prepare(
        'SELECT
           CASE
             WHEN DATE(logged_at) >= :this_mon THEN "this_week"
             ELSE "last_week"
           END AS week,
           ROUND(AVG(pressure), 2) AS avg_pressure,
           ROUND(AVG(friction),  2) AS avg_friction,
           ROUND(AVG(energy),    2) AS avg_energy,
           COUNT(*)                 AS entry_count
         FROM entries
         WHERE user_id = :uid
           AND DATE(logged_at) >= :last_mon
           AND DATE(logged_at) <= :today
         GROUP BY week'
    );
    $stmt->execute([
        ':uid'      => $uid,
        ':this_mon' => $thisMonday,
        ':last_mon' => $lastMonday,
        ':today'    => $now->format('Y-m-d'),
    ]);

    $rows   = $stmt->fetchAll();
    $result = ['this_week' => null, 'last_week' => null];
    foreach ($rows as $row) {
        $key = $row['week'];
        $result[$key] = [
            'pressure'    => (float) $row['avg_pressure'],
            'friction'    => (float) $row['avg_friction'],
            'energy'      => (float) $row['avg_energy'],
            'entry_count' => (int)   $row['entry_count'],
        ];
    }

    json_response($result);

} catch (PDOException $e) {
    json_response(['error' => 'Database error'], 500);
}
