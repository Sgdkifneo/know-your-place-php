<?php
/* signup.php - creates an account (and, for a company admin, their establishment). */
require __DIR__ . '/helpers.php';
require_method('POST');

$data     = read_json();
$name     = trim((string) ($data['name'] ?? ''));
$password = (string) ($data['password'] ?? '');
$role     = $data['role'] ?? '';

// 1. Check what the visitor typed
if (!in_array($role, ['user', 'admin'], true)) {
    fail(400, 'Choose User or Company Admin.');
}
if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9 ._-]{2,39}$/', $name)) {
    fail(400, 'Name must be 3-40 characters: letters, numbers, spaces, . _ -');
}
if (strlen($password) < 6 || strlen($password) > 100) {
    fail(400, 'Password must be at least 6 characters.');
}

$pdo = db();

// 2. Is the name taken?  (the ? is filled in safely - this stops SQL injection)
$stmt = $pdo->prepare('SELECT 1 FROM users WHERE name = ?');
$stmt->execute([$name]);
if ($stmt->fetch()) {
    fail(409, 'That name is already taken.');
}

// 3. Save everything. A transaction means "all or nothing".
$pdo->beginTransaction();
try {
    $establishmentId = null;

    if ($role === 'admin') {
        $establishmentName = trim((string) ($data['establishmentName'] ?? ''));
        if (strlen($establishmentName) < 2 || strlen($establishmentName) > 80) {
            $pdo->rollBack();
            fail(400, 'Enter your establishment name (2-80 characters).');
        }
        $total = clean_int($data['totalSpaces'] ?? null, 'Total parking spaces');

        $stmt = $pdo->prepare('SELECT 1 FROM establishments WHERE name = ?');
        $stmt->execute([$establishmentName]);
        if ($stmt->fetch()) {
            $pdo->rollBack();
            fail(409, 'An establishment with that name already exists.');
        }

        $stmt = $pdo->prepare('INSERT INTO establishments (name, available, occupied) VALUES (?, ?, 0)');
        $stmt->execute([$establishmentName, $total]);
        $establishmentId = (int) $pdo->lastInsertId();
    }

    $stmt = $pdo->prepare('INSERT INTO users (name, password_hash, role, establishment_id) VALUES (?, ?, ?, ?)');
    // password_hash() scrambles the password so the real one is never stored
    $stmt->execute([$name, password_hash($password, PASSWORD_DEFAULT), $role, $establishmentId]);
    $userId = (int) $pdo->lastInsertId();

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}

// 4. Log them in right away
session_regenerate_id(true);
$_SESSION['user_id'] = $userId;

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
json_out(['user' => user_json($stmt->fetch())], 201);
