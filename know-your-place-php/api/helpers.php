<?php
/*
 * helpers.php - shared code. Every other file in api/ starts with:
 *     require __DIR__ . '/helpers.php';
 * so these settings and functions are available everywhere.
 */

// ---------------------------------------------------------------- settings
// XAMPP defaults: user "root" and an EMPTY password. Change these if yours differ.
const DB_HOST = '127.0.0.1';
const DB_NAME = 'kypp';
const DB_USER = 'root';
const DB_PASS = '';

const MAX_COUNT = 1000000;

// ---------------------------------------------------------------- session
// A "session" is how PHP remembers who is logged in. The browser keeps a small
// cookie with a random ID; PHP keeps the matching data ($_SESSION) on the server.
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// ---------------------------------------------------------------- output
// Every API file answers with JSON, which our JavaScript reads with fetch().
function json_out(array $data, int $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data);
    exit;                       // stop running the file
}

function fail(int $status, string $message)
{
    json_out(['error' => $message], $status);
}

// If anything unexpected breaks, answer with a clean JSON error instead of a PHP crash page.
set_exception_handler(function (Throwable $e) {
    error_log($e->getMessage());
    fail(500, 'Server problem. Is MySQL running, and did you open setup.php once?');
});

// ---------------------------------------------------------------- request helpers
function require_method(string $method)
{
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        fail(405, 'Method not allowed.');
    }
}

// Reads the JSON that app.js sends in the request body.
function read_json(): array
{
    $raw = file_get_contents('php://input');
    if (strlen($raw) > 10000) {
        fail(413, 'Request is too large.');
    }
    $data = json_decode($raw === '' ? '{}' : $raw, true);
    if (!is_array($data)) {
        fail(400, 'Request body must be valid JSON.');
    }
    return $data;
}

// Accepts only whole numbers from 0 to MAX_COUNT.
function clean_int($value, string $field): int
{
    if (!is_int($value) || $value < 0 || $value > MAX_COUNT) {
        fail(400, "$field must be a whole number from 0 to " . MAX_COUNT . '.');
    }
    return $value;
}

// ---------------------------------------------------------------- database
// PDO is PHP's built-in tool for talking to MySQL.
function db(): PDO
{
    static $pdo = null;         // "static" = connect once, then reuse
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}

// ---------------------------------------------------------------- login check
// Returns the logged-in user's row, or stops with a 401 error.
function current_user(): array
{
    if (empty($_SESSION['user_id'])) {
        fail(401, 'Please log in first.');
    }
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        fail(401, 'Your session expired. Please log in again.');
    }
    return $user;
}

// ---------------------------------------------------------------- shape the answers
function user_json(array $u): array
{
    return [
        'id'              => (int) $u['id'],
        'name'            => $u['name'],
        'role'            => $u['role'],
        'establishmentId' => $u['establishment_id'] === null ? null : (int) $u['establishment_id'],
    ];
}

function establishment_json(array $r): array
{
    return [
        'id'        => (int) $r['id'],
        'name'      => $r['name'],
        'available' => (int) $r['available'],
        'occupied'  => (int) $r['occupied'],
        'updatedAt' => gmdate('Y-m-d\TH:i:s\Z', (int) $r['updated_ts']),
    ];
}

// SQL for reading an establishment (UNIX_TIMESTAMP avoids time-zone confusion).
const EST_SELECT = 'SELECT id, name, available, occupied, UNIX_TIMESTAMP(updated_at) AS updated_ts FROM establishments';
