<?php
/* update.php - SAVE UPDATE button. Only the company admin of that establishment may use it. */
require __DIR__ . '/helpers.php';
require_method('POST');

$user = current_user();
if ($user['role'] !== 'admin') {
    fail(403, 'Only company admins can update parking counts.');
}

$data      = read_json();
$id        = $data['id'] ?? null;
$available = clean_int($data['available'] ?? null, 'Parking availability');
$occupied  = clean_int($data['occupied'] ?? null, 'Parking occupied');

// An admin may only change their OWN establishment
if (!is_int($id) || $user['establishment_id'] === null || (int) $user['establishment_id'] !== $id) {
    fail(403, 'You can only update your own establishment.');
}

$pdo = db();
$stmt = $pdo->prepare('UPDATE establishments SET available = ?, occupied = ?, updated_at = NOW() WHERE id = ?');
$stmt->execute([$available, $occupied, $id]);

// keep a history row
$stmt = $pdo->prepare('INSERT INTO parking_updates (establishment_id, available, occupied, updated_by) VALUES (?, ?, ?, ?)');
$stmt->execute([$id, $available, $occupied, $user['id']]);

$stmt = $pdo->prepare(EST_SELECT . ' WHERE id = ?');
$stmt->execute([$id]);
json_out(['establishment' => establishment_json($stmt->fetch())]);
