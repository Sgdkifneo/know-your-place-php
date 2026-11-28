<?php
/*
 * setup.php - run ONCE by opening http://localhost/know-your-place-php/setup.php
 * It builds the database from database/database.sql and creates the demo company admin.
 * Safe to open again: it never deletes anything. Delete this file before putting the site online.
 */
require __DIR__ . '/api/helpers.php';

header('Content-Type: text/html; charset=utf-8');

function page(string $title, string $body)
{
    echo "<!DOCTYPE html><meta charset='utf-8'><title>Setup</title>"
       . "<body style='font-family:Arial,sans-serif;max-width:40rem;margin:3rem auto;padding:0 1rem;line-height:1.5'>"
       . "<h1>$title</h1>$body</body>";
    exit;
}

try {
    // 1. connect to MySQL itself (the database may not exist yet) and run the .sql file
    $server = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $server->exec(file_get_contents(__DIR__ . '/database/database.sql'));

    // 2. create the demo admin for University of the Visayas if it is missing
    $pdo = db();
    $exists = $pdo->prepare('SELECT 1 FROM users WHERE name = ?');
    $exists->execute(['uv_admin']);
    if (!$exists->fetch()) {
        $est = $pdo->prepare('SELECT id FROM establishments WHERE name = ?');
        $est->execute(['University of the Visayas']);
        $estId = $est->fetchColumn();

        $stmt = $pdo->prepare("INSERT INTO users (name, password_hash, role, establishment_id) VALUES ('uv_admin', ?, 'admin', ?)");
        $stmt->execute([password_hash('parking123', PASSWORD_DEFAULT), $estId ?: null]);
    }
} catch (Throwable $e) {
    page('Setup failed', '<p>' . htmlspecialchars($e->getMessage()) . '</p>'
        . '<p>Check that <b>MySQL is started</b> in the XAMPP Control Panel, and that DB_USER / DB_PASS at the top of api/helpers.php match your MySQL login.</p>');
}

page('Setup finished', '<p>The database <b>kypp</b> is ready.</p>'
    . '<p>Demo company admin: name <b>uv_admin</b>, password <b>parking123</b></p>'
    . '<p><a href="index.html">Open the website</a></p>');
