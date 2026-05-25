<?php
// ============================================================
// Dial System — config.php
// Fill in your cPanel database credentials, then upload.
// Keep this file ABOVE your public_html if possible, or ensure
// your .htaccess blocks direct access to .php config files.
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'donburn_dials');       // e.g. youruser_dials
define('DB_USER', 'donburn_dials');       // e.g. youruser_dials
define('DB_PASS', 'hiqjok-gycfiz-jytHi3');
define('DB_CHARSET', 'utf8mb4');

// Session cookie name — change if you have other PHP apps on the same domain
define('SESSION_NAME', 'dial_session');

// App timezone — set to your local timezone
// Full list: https://www.php.net/manual/en/timezones.php
define('APP_TIMEZONE', 'America/Phoenix');

// Invite token — share this URL to let someone register:
// https://yourdomain.com/dials/register.php?invite=jMPfn1khr6VYSMCQlQCT43vFlOQHvS6m
// Change this string at any time to invalidate all existing invite links.
define('INVITE_TOKEN', 'jMPfn1khr6VYSMCQlQCT43vFlOQHvS6m');

// ============================================================
// DO NOT EDIT BELOW THIS LINE
// ============================================================

date_default_timezone_set(APP_TIMEZONE);

function get_db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

function require_auth(): void {
    session_name(SESSION_NAME);
    session_start();
    if (empty($_SESSION['user_id'])) {
        if (is_api_request()) {
            http_response_code(401);
            echo json_encode(['error' => 'Not authenticated']);
            exit;
        }
        header('Location: /dials/index.php');
        exit;
    }
}

function is_api_request(): bool {
    return str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/');
}

function json_response(mixed $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
