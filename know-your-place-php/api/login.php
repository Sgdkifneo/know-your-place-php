<?php
/* login.php - checks name + password and starts a session. */
require __DIR__ . '/helpers.php';
require_method('POST');

$data     = read_json();
$name     = trim((string) ($data['name'] ?? ''));
$password = (string) ($data['password'] ?? '');
$role     = $data['role'] ?? '';

// Simple brake against guessing passwords: 5 wrong tries per minute per browser.
$now   = time();
$fails = array_filter($_SESSION['login_fails'] ?? [], fn($t) => $now - $t < 60);
if (count($fails) >= 5) {
    $_SESSION['login_fails'] = $fails;
    fail(429, 'Too many attempts. Wait a minute and try again.');
}

$stmt = db()->prepare('SELECT * FROM users WHERE name = ?');
$stmt->execute([$name]);
$user = $stmt->fetch();

// password_verify() compares what was typed with the scrambled copy in the database
if (!$user || !password_verify($password, $user['password_hash'])) {
    $fails[] = $now;
    $_SESSION['login_fails'] = $fails;
    fail(401, 'Wrong name or password.');
}

if (in_array($role, ['user', 'admin'], true) && $user['role'] !== $role) {
    $who = $user['role'] === 'admin' ? 'a Company Admin' : 'a User';
    fail(403, "This account is $who account. Go back and choose the other option.");
}

session_regenerate_id(true);          // new session ID after login (security)
$_SESSION['user_id']     = (int) $user['id'];
$_SESSION['login_fails'] = [];

json_out(['user' => user_json($user)]);
