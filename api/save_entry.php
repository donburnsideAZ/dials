<?php
// ============================================================
// Dial System — api/save_entry.php
// POST: saves a new entry. Returns the saved entry as JSON.
// ============================================================

require_once __DIR__ . '/../config.php';
require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed'], 405);
}

$body = json_decode(file_get_contents('php://input'), true);
if (!$body) {
    json_response(['error' => 'Invalid JSON body'], 400);
}

// Validate and clamp values 0–3
$pressure = max(0, min(3, (int)($body['pressure'] ?? 0)));
$friction = max(0, min(3, (int)($body['friction'] ?? 0)));
$energy   = max(0, min(3, (int)($body['energy']   ?? 0)));
$note     = isset($body['note']) ? trim(substr($body['note'], 0, 1000)) : null;
$note     = $note === '' ? null : $note;

// Use client timestamp if provided and valid, else server time
$logged_at = date('Y-m-d H:i:s');
if (!empty($body['logged_at'])) {
    $ts = strtotime($body['logged_at']);
    if ($ts !== false) {
        $logged_at = date('Y-m-d H:i:s', $ts);
    }
}

try {
    $db   = get_db();
    $stmt = $db->prepare(
        'INSERT INTO entries (user_id, logged_at, pressure, friction, energy, note)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $_SESSION['user_id'],
        $logged_at,
        $pressure,
        $friction,
        $energy,
        $note,
    ]);
    $id = $db->lastInsertId();

    json_response([
        'ok'         => true,
        'id'         => (int)$id,
        'logged_at'  => $logged_at,
        'pressure'   => $pressure,
        'friction'   => $friction,
        'energy'     => $energy,
        'note'       => $note,
    ]);
} catch (PDOException $e) {
    json_response(['error' => 'Database error'], 500);
}
