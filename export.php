<?php
// ============================================================
// Dial System — export.php
// Downloads all entries as a CSV file.
// Phase 4 item — wired up here so the trends link works.
// ============================================================

require_once __DIR__ . '/config.php';
require_auth();

$db  = get_db();
$uid = $_SESSION['user_id'];

try {
    $stmt = $db->prepare(
        'SELECT logged_at, pressure, friction, energy, note
         FROM entries
         WHERE user_id = ?
         ORDER BY logged_at ASC'
    );
    $stmt->execute([$uid]);
    $rows = $stmt->fetchAll();

    $filename = 'dial-system-export-' . date('Y-m-d') . '.csv';

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['timestamp', 'pressure', 'friction', 'energy', 'note']);
    foreach ($rows as $row) {
        fputcsv($out, [
            $row['logged_at'],
            $row['pressure'],
            $row['friction'],
            $row['energy'],
            $row['note'] ?? '',
        ]);
    }
    fclose($out);

} catch (PDOException $e) {
    http_response_code(500);
    echo 'Export failed. Please try again.';
}
