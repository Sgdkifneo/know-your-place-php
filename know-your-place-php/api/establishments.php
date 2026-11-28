<?php
/*
 * establishments.php - READ parking places (must be logged in).
 *   establishments.php?q=visayas   -> search by name
 *   establishments.php?id=1        -> one establishment (its available / occupied counts)
 */
require __DIR__ . '/helpers.php';
require_method('GET');
current_user();                       // stops with 401 if not logged in

$pdo = db();

// ----- one establishment
if (isset($_GET['id'])) {
    $stmt = $pdo->prepare(EST_SELECT . ' WHERE id = ?');
    $stmt->execute([(int) $_GET['id']]);
    $row = $stmt->fetch();
    if (!$row) {
        fail(404, 'Establishment not found.');
    }
    json_out(['establishment' => establishment_json($row)]);
}

// ----- search list
$term = substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
// % and _ are wildcards in SQL LIKE, so escape them to search for them literally
$like = '%' . addcslashes($term, '%_\\') . '%';

$stmt = $pdo->prepare(EST_SELECT . ' WHERE name LIKE ? ORDER BY name LIMIT 20');
$stmt->execute([$like]);

json_out(['establishments' => array_map('establishment_json', $stmt->fetchAll())]);
